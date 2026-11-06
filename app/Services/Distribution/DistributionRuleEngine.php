<?php

namespace App\Services\Distribution;

use App\Enums\JivoChatStatus;
use App\Enums\NotificationTemplateSubject;
use App\Enums\UserStatus;
use App\Jobs\EscalateUnacceptedJivoChat;
use App\Logging\AuditLogger;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\JivoChat;
use App\Models\JivoChatRating;
use App\Models\User;
use App\Services\Jivo\JivoSystemMessageService;
use App\Services\Notifications\JivoChatNotificationDispatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class DistributionRuleEngine
{
    /**
     * Конструктор движка правил распределения.
     *
     * @param  DistributionRuleParser  $parser  Парсер условий правил.
     * @param  DistributionRuleEvaluator  $evaluator  Оценщик условий правил.
     * @param  JivoChatNotificationDispatcher  $notificationDispatcher  Диспетчер уведомлений для чатов Jivo.
     * @param  AuditLogger  $auditLogger  Логгер аудита действий.
     * @param  JivoSystemMessageService  $systemMessageService  Сервис системных сообщений Jivo.
     */
    public function __construct(
        private readonly DistributionRuleParser $parser,
        private readonly DistributionRuleEvaluator $evaluator,
        private readonly JivoChatNotificationDispatcher $notificationDispatcher,
        private readonly AuditLogger $auditLogger,
        private readonly JivoSystemMessageService $systemMessageService,
    ) {}

    /**
     * Применяет первое подходящее правило и назначает наименее загруженного сотрудника.
     *
     * @param  JivoChat  $chat  Чат, для которого выполняется распределение.
     * @param  string  $topic  Текст первого входящего сообщения.
     * @return User|null Назначенный сотрудник либо null, если подходящего правила нет.
     */
    public function apply(JivoChat $chat, string $topic): ?User
    {
        $chat->loadMissing('client');

        $rules = DistributionRule::query()
            ->where('is_active', true)
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        foreach ($rules as $rule) {
            try {
                $conditions = $this->parser->parse($rule->conditions ?? []);
            } catch (InvalidArgumentException $exception) {
                Log::warning('Пропущено правило распределения с некорректными условиями.', [
                    'distribution_rule_id' => $rule->id,
                    'exception' => $exception->getMessage(),
                ]);

                continue;
            }

            $actions = $rule->actions ?? [];
            $rawTargetDepartmentId = $actions['department_id'] ?? null;
            $targetDepartmentId = $rawTargetDepartmentId === null
                ? null
                : filter_var($rawTargetDepartmentId, FILTER_VALIDATE_INT);
            $targetUserId = $actions['user_id'] ?? null;

            if (
                $targetDepartmentId !== null
                && (
                    $targetDepartmentId === false
                    || $targetDepartmentId < 1
                    || Department::query()->whereKey($targetDepartmentId)->doesntExist()
                )
            ) {
                Log::warning('Пропущено правило распределения без действующего целевого отдела.', [
                    'distribution_rule_id' => $rule->id,
                    'department_id' => $actions['department_id'] ?? null,
                ]);

                continue;
            }

            if ($targetUserId !== null) {
                $targetUserId = filter_var($targetUserId, FILTER_VALIDATE_INT);

                if ($targetUserId === false || $targetUserId < 1) {
                    Log::warning('Пропущено правило распределения с некорректным сотрудником.', [
                        'distribution_rule_id' => $rule->id,
                    ]);

                    continue;
                }
            }

            $candidates = User::query()
                ->when(
                    $targetDepartmentId !== null,
                    fn (Builder $query) => $query->whereHas(
                        'departments',
                        fn (Builder $query) => $query->whereKey($targetDepartmentId),
                    ),
                    fn (Builder $query) => $query->whereHas('departments'),
                )
                ->when($targetUserId !== null, fn (Builder $query) => $query->whereKey($targetUserId))
                ->with('departments:id')
                ->withCount([
                    'assignedChats as active_chats_count' => fn (Builder $query) => $query
                        ->whereIn('status', [
                            JivoChatStatus::Active->value,
                            JivoChatStatus::Accepted->value,
                        ]),
                ])
                ->orderBy('id')
                ->get();

            if ($candidates->isEmpty()) {
                continue;
            }

            $candidateIds = array_values(array_map('intval', $candidates->modelKeys()));
            $ratingAverages = $this->averageRatingsFor($candidateIds);
            $matchingCandidates = $candidates
                ->filter(function (User $candidate) use ($chat, $conditions, $ratingAverages, $targetDepartmentId, $topic): bool {
                    $resolvedDepartmentId = $targetDepartmentId ?? $this->resolveDepartmentIdForCandidate($candidate);
                    $context = [
                        'channel' => $chat->channel_type ?: $chat->channel_id,
                        'topic' => $topic,
                        'city' => $chat->client?->city,
                        'region' => $chat->client?->meta['region'] ?? null,
                        'employee_load' => (int) $candidate->getAttribute('active_chats_count'),
                        'employee_status' => $candidate->status->value,
                        'employee_rating' => $ratingAverages[$candidate->id] ?? null,
                        'department' => $resolvedDepartmentId,
                    ];

                    return $candidate->status === UserStatus::Available
                        && $this->evaluator->matches($conditions, $context);
                })
                ->all();

            if ($matchingCandidates === []) {
                continue;
            }

            usort($matchingCandidates, function (User $first, User $second) use ($ratingAverages): int {
                $loadOrder = (int) $first->getAttribute('active_chats_count') <=> (int) $second->getAttribute('active_chats_count');

                if ($loadOrder !== 0) {
                    return $loadOrder;
                }

                $ratingOrder = ($ratingAverages[$second->id] ?? 0) <=> ($ratingAverages[$first->id] ?? 0);

                return $ratingOrder !== 0 ? $ratingOrder : $first->id <=> $second->id;
            });

            $assignee = $matchingCandidates[0];
            $selectedDepartmentId = $targetDepartmentId ?? $this->resolveDepartmentIdForCandidate($assignee);

            if ($selectedDepartmentId === null) {
                Log::warning('Пропущено правило распределения без доступного отдела у выбранного сотрудника.', [
                    'distribution_rule_id' => $rule->id,
                    'selected_user_id' => $assignee->id,
                ]);

                continue;
            }

            $department = Department::query()->findOrFail($selectedDepartmentId);
            $assignmentToken = Str::uuid()->toString();
            $meta = $chat->meta ?? [];
            $meta['escalation_retries'] = 0;
            $meta['assignment_user_ids'] = [$assignee->id];
            $meta['assignment_token'] = $assignmentToken;
            $wasAssigned = $chat->assigned_user_id !== null;

            $chat->update([
                'department_id' => $selectedDepartmentId,
                'assigned_user_id' => $assignee->id,
                'meta' => $meta,
            ]);
            $this->systemMessageService->create(
                $chat,
                sprintf(
                    'Системой %s сотрудник %s',
                    $wasAssigned ? 'переназначен' : 'назначен',
                    $assignee->name,
                ),
            );
            $this->auditLogger->record('chat.assignment_selected', $chat, [
                'source' => 'distribution_rule',
                'distribution_rule_id' => $rule->id,
                'selected_user_id' => $assignee->id,
                'candidate_count' => count($matchingCandidates),
                'active_chats_count' => (int) $assignee->getAttribute('active_chats_count'),
                'average_rating' => $ratingAverages[$assignee->id] ?? null,
            ], departmentId: $selectedDepartmentId);

            EscalateUnacceptedJivoChat::dispatch(
                $chat->id,
                $assignee->id,
                $assignmentToken,
            )
                ->delay(now()->addSeconds($department->acceptance_timeout_seconds))
                ->afterCommit();

            $this->notificationDispatcher->send(
                $assignee,
                $chat,
                NotificationTemplateSubject::NewChat,
            );

            return $assignee;
        }

        $this->auditLogger->record('chat.assignment_not_found', $chat, [
            'source' => 'distribution_rule',
            'reason' => 'no_matching_rule_or_available_employee',
            'rules_checked' => $rules->modelKeys(),
        ], departmentId: $chat->department_id);

        return null;
    }

    /**
     * Находит следующего доступного менеджера отдела с учётом нагрузки и рейтинга.
     *
     * @param  JivoChat  $chat  Чат, для которого выбирается менеджер.
     * @param  list<int>  $excludedUserIds  Идентификаторы уже пробовавших менеджеров.
     * @return User|null Следующий доступный менеджер либо null, если кандидатов нет.
     */
    public function findNextAvailableManager(JivoChat $chat, array $excludedUserIds): ?User
    {
        if ($chat->department_id === null) {
            $this->auditLogger->record('chat.assignment_not_found', $chat, [
                'source' => 'escalation',
                'reason' => 'department_missing',
                'excluded_user_ids' => $excludedUserIds,
            ]);

            return null;
        }

        $candidates = User::query()
            ->whereHas('departments', fn (Builder $query) => $query->whereKey($chat->department_id))
            ->where('status', UserStatus::Available)
            ->whereNotIn('id', $excludedUserIds)
            ->withCount([
                'assignedChats as active_chats_count' => fn (Builder $query) => $query
                    ->whereIn('status', [
                        JivoChatStatus::Active->value,
                        JivoChatStatus::Accepted->value,
                    ]),
            ])
            ->orderBy('id')
            ->get();

        if ($candidates->isEmpty()) {
            $this->auditLogger->record('chat.assignment_not_found', $chat, [
                'source' => 'escalation',
                'reason' => 'no_available_employee',
                'excluded_user_ids' => $excludedUserIds,
            ], departmentId: $chat->department_id);

            return null;
        }

        $ratingAverages = $this->averageRatingsFor(array_values(array_map('intval', $candidates->modelKeys())));
        $matchingCandidates = $candidates->all();

        usort($matchingCandidates, function (User $first, User $second) use ($ratingAverages): int {
            $loadOrder = (int) $first->getAttribute('active_chats_count')
                <=> (int) $second->getAttribute('active_chats_count');

            if ($loadOrder !== 0) {
                return $loadOrder;
            }

            $ratingOrder = ($ratingAverages[$second->id] ?? 0) <=> ($ratingAverages[$first->id] ?? 0);

            return $ratingOrder !== 0 ? $ratingOrder : $first->id <=> $second->id;
        });

        $assignee = $matchingCandidates[0] ?? null;

        if ($assignee === null) {
            $this->auditLogger->record('chat.assignment_not_found', $chat, [
                'source' => 'escalation',
                'reason' => 'no_available_employee',
                'excluded_user_ids' => $excludedUserIds,
            ], departmentId: $chat->department_id);

            return null;
        }

        $this->auditLogger->record('chat.assignment_selected', $chat, [
            'source' => 'escalation',
            'selected_user_id' => $assignee->id,
            'candidate_count' => count($matchingCandidates),
            'excluded_user_ids' => $excludedUserIds,
            'active_chats_count' => (int) $assignee->getAttribute('active_chats_count'),
            'average_rating' => $ratingAverages[$assignee->id] ?? null,
        ], departmentId: $chat->department_id);

        return $assignee;
    }

    /**
     * Возвращает отдел сотрудника с минимальным идентификатором.
     *
     * @param  User  $candidate  Сотрудник, для которого выбирается отдел.
     */
    private function resolveDepartmentIdForCandidate(User $candidate): ?int
    {
        $departmentId = $candidate->departments
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->sort()
            ->first();

        return $departmentId !== null ? (int) $departmentId : null;
    }

    /**
     * Вычисляет среднюю оценку завершённых чатов каждого кандидата по шкале от 1 до 5.
     *
     * @param  list<int>  $userIds  Идентификаторы сотрудников.
     * @return array<int, float> Средняя оценка сотрудника по его завершённым чатам.
     */
    private function averageRatingsFor(array $userIds): array
    {
        return JivoChatRating::query()
            ->join('jivo_chats', 'jivo_chats.jivo_chat_id', '=', 'jivo_chat_ratings.jivo_chat_id')
            ->whereIn('jivo_chats.assigned_user_id', $userIds)
            ->selectRaw(
                "jivo_chats.assigned_user_id, AVG(CASE jivo_chat_ratings.rating
                    WHEN 'bad' THEN 1
                    WHEN 'badnormal' THEN 2
                    WHEN 'normal' THEN 3
                    WHEN 'goodnormal' THEN 4
                    WHEN 'good' THEN 5
                    ELSE NULL
                END) AS average_rating",
            )
            ->groupBy('jivo_chats.assigned_user_id')
            ->get()
            ->mapWithKeys(fn (JivoChatRating $rating): array => [
                (int) $rating->getAttribute('assigned_user_id') => (float) $rating->getAttribute('average_rating'),
            ])
            ->all();
    }
}
