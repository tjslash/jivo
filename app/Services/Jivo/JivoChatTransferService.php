<?php

namespace App\Services\Jivo;

use App\Enums\JivoChatStatus;
use App\Enums\JivoChatTransferReason;
use App\Enums\NotificationTemplateSubject;
use App\Enums\UserStatus;
use App\Jobs\EscalateUnacceptedJivoChat;
use App\Logging\AuditLogger;
use App\Models\JivoChat;
use App\Models\User;
use App\Services\Notifications\JivoChatNotificationDispatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JivoChatTransferService
{
    /**
     * Конструктор сервиса передачи чатов Jivo.
     *
     * @param  AuditLogger  $auditLogger  Логгер аудита действий.
     * @param  JivoSystemMessageService  $systemMessageService  Сервис системных сообщений Jivo.
     * @param  JivoChatNotificationDispatcher  $notificationDispatcher  Диспетчер уведомлений для чатов Jivo.
     */
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly JivoSystemMessageService $systemMessageService,
        private readonly JivoChatNotificationDispatcher $notificationDispatcher,
    ) {}

    /**
     * Возвращает доступных менеджеров отдела, начиная с наименее загруженных.
     *
     * @param  User  $currentManager  Менеджер, передающий чат.
     * @param  JivoChat  $chat  Чат для передачи.
     * @return Collection<int, User> Доступные получатели передачи с подсчитанной нагрузкой.
     */
    public function recommendedManagers(User $currentManager, JivoChat $chat): Collection
    {
        if (
            $chat->department_id === null
            || ! $currentManager->departments()->whereKey($chat->department_id)->exists()
        ) {
            return new Collection;
        }

        return User::query()
            ->whereHas('departments', fn (Builder $query) => $query->whereKey($chat->department_id))
            ->where('status', UserStatus::Available)
            ->whereKeyNot($currentManager->id)
            ->withCount([
                'assignedChats as active_chats_count' => fn (Builder $query) => $query
                    ->whereIn('status', [
                        JivoChatStatus::Active->value,
                        JivoChatStatus::Accepted->value,
                    ]),
            ])
            ->orderBy('active_chats_count')
            ->orderBy('id')
            ->get(['id', 'name']);
    }

    /**
     * Передаёт чат выбранному доступному менеджеру.
     *
     * @param  JivoChat  $chat  Передаваемый чат.
     * @param  User  $currentManager  Менеджер, передающий чат.
     * @param  int  $managerId  Идентификатор получателя.
     * @param  JivoChatTransferReason  $reason  Причина передачи.
     * @param  string|null  $comment  Комментарий к передаче.
     * @return bool Признак успешной передачи.
     */
    public function transfer(
        JivoChat $chat,
        User $currentManager,
        int $managerId,
        JivoChatTransferReason $reason,
        ?string $comment,
    ): bool {
        /** @var array{assignment_token: string}|null $assignment */
        $assignment = DB::transaction(function () use (
            $chat,
            $currentManager,
            $managerId,
            $reason,
            $comment,
        ): ?array {
            $lockedChat = JivoChat::query()
                ->lockForUpdate()
                ->findOrFail($chat->id);

            if (
                ! in_array($lockedChat->status, [
                    JivoChatStatus::Active->value,
                    JivoChatStatus::Accepted->value,
                ], true)
                || $lockedChat->assigned_user_id !== $currentManager->id
                || $lockedChat->department_id === null
                || ! $currentManager->departments()->whereKey($lockedChat->department_id)->exists()
            ) {
                return null;
            }

            $targetManager = User::query()
                ->lockForUpdate()
                ->find($managerId);

            if (
                $targetManager === null
                || $targetManager->id === $currentManager->id
                || $targetManager->status !== UserStatus::Available
                || ! $targetManager->departments()
                    ->whereKey($lockedChat->department_id)
                    ->exists()
            ) {
                return null;
            }

            $assignmentToken = Str::uuid()->toString();
            $meta = $lockedChat->meta ?? [];
            $meta['escalation_retries'] = 0;
            $meta['assignment_user_ids'] = [$currentManager->id, $targetManager->id];
            $meta['assignment_token'] = $assignmentToken;

            $lockedChat->update([
                'assigned_user_id' => $targetManager->id,
                'status' => JivoChatStatus::Active->value,
                'accepted_at' => null,
                'meta' => $meta,
            ]);

            $this->systemMessageService->create(
                $lockedChat,
                sprintf(
                    'Сотрудник %s передал чат сотруднику %s. Причина: %s, Комментарий: %s',
                    $currentManager->name,
                    $targetManager->name,
                    $reason->value,
                    $comment ?? '',
                ),
            );

            return [
                'assignment_token' => $assignmentToken,
            ];
        });

        if ($assignment === null) {
            return false;
        }

        $chat->refresh();
        $department = $chat->department()->firstOrFail();
        $recipient = User::query()->findOrFail($managerId);

        $this->auditLogger->record('chat.transferred', $chat, [
            'previous_user_id' => $currentManager->id,
            'new_user_id' => $managerId,
            'reason' => $reason->value,
            'comment' => $comment,
            'status' => JivoChatStatus::Active->value,
        ], $currentManager, $chat->department_id);

        $this->notificationDispatcher->send(
            $recipient,
            $chat,
            NotificationTemplateSubject::NewChat,
        );

        EscalateUnacceptedJivoChat::dispatch(
            $chat->id,
            $managerId,
            $assignment['assignment_token'],
        )
            ->delay(now()->addSeconds($department->acceptance_timeout_seconds))
            ->afterCommit();

        return true;
    }
}
