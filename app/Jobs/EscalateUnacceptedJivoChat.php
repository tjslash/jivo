<?php

namespace App\Jobs;

use App\Enums\JivoChatStatus;
use App\Enums\NotificationTemplateSubject;
use App\Events\JivoChatListUpdated;
use App\Logging\AuditLogger;
use App\Models\JivoChat;
use App\Services\Distribution\DistributionRuleEngine;
use App\Services\Jivo\JivoSystemMessageService;
use App\Services\Notifications\JivoChatNotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EscalateUnacceptedJivoChat implements ShouldQueue
{
    use Dispatchable, Queueable;

    /**
     * Создаёт задачу для эскалации непринятого чата.
     *
     * @param  int  $chatId  ID чата.
     * @param  int  $assignedUserId  ID текущего назначенного пользователя.
     * @param  string  $assignmentToken  Токен назначения.
     */
    public function __construct(
        public int $chatId,
        public int $assignedUserId,
        public string $assignmentToken,
    ) {}

    /**
     * Переназначает чат следующему менеджеру, если текущий не принял его вовремя.
     *
     * @param  DistributionRuleEngine  $distributionRuleEngine  Движок правил распределения.
     * @param  JivoChatNotificationDispatcher  $notificationDispatcher  Диспетчер уведомлений о чате.
     * @param  AuditLogger  $auditLogger  Логгер аудита.
     * @param  JivoSystemMessageService  $systemMessageService  Сервис системных сообщений Jivo.
     */
    public function handle(
        DistributionRuleEngine $distributionRuleEngine,
        JivoChatNotificationDispatcher $notificationDispatcher,
        AuditLogger $auditLogger,
        JivoSystemMessageService $systemMessageService,
    ): void {
        $chat = DB::transaction(function () use (
            $distributionRuleEngine,
            $notificationDispatcher,
            $auditLogger,
            $systemMessageService,
        ): ?JivoChat {
            $chat = JivoChat::query()
                ->lockForUpdate()
                ->find($this->chatId);

            if (
                $chat === null
                || $chat->status !== JivoChatStatus::Active->value
                || $chat->assigned_user_id !== $this->assignedUserId
                || ($chat->meta['assignment_token'] ?? null) !== $this->assignmentToken
            ) {
                return null;
            }

            $meta = $chat->meta ?? [];
            $retries = (int) ($meta['escalation_retries'] ?? 0);
            $assignedUserIds = $meta['assignment_user_ids'] ?? [$this->assignedUserId];
            $assignedUserIds = is_array($assignedUserIds)
                ? array_values(array_unique(array_map('intval', $assignedUserIds)))
                : [$this->assignedUserId];
            $auditLogger->record('chat.escalation_attempted', $chat, [
                'previous_user_id' => $this->assignedUserId,
                'escalation_retries' => $retries,
                'excluded_user_ids' => $assignedUserIds,
                'reason' => 'acceptance_timeout',
            ], departmentId: $chat->department_id);

            $previousManager = $chat->assignedUser;

            if ($previousManager !== null) {
                $notificationDispatcher->send(
                    $previousManager,
                    $chat,
                    NotificationTemplateSubject::UnansweredChatReminder,
                );
            }

            $department = $chat->department;

            if ($department === null) {
                Log::channel('jivo')->warning('Не удалось эскалировать чат без отдела.', [
                    'chat_id' => $chat->id,
                ]);

                $this->markUnassigned($chat, $auditLogger, $systemMessageService, 'department_missing');

                return $chat;
            }

            if ($retries >= $department->manager_search_retries) {
                $this->markUnassigned($chat, $auditLogger, $systemMessageService, 'retry_limit_reached');

                return $chat;
            }

            $nextManager = $distributionRuleEngine->findNextAvailableManager($chat, $assignedUserIds);

            if ($nextManager === null) {
                $this->markUnassigned($chat, $auditLogger, $systemMessageService, 'no_available_manager');

                return $chat;
            }

            $assignmentToken = Str::uuid()->toString();
            $meta['escalation_retries'] = $retries + 1;
            $meta['assignment_user_ids'] = [...$assignedUserIds, $nextManager->id];
            $meta['assignment_token'] = $assignmentToken;

            $previousManagerId = $chat->assigned_user_id;
            $chat->update([
                'assigned_user_id' => $nextManager->id,
                'meta' => $meta,
            ]);
            $systemMessageService->create(
                $chat,
                sprintf('Системой переназначен сотрудник %s', $nextManager->name),
            );
            $auditLogger->record('chat.reassigned', $chat, [
                'previous_user_id' => $previousManagerId,
                'new_user_id' => $nextManager->id,
                'reason' => 'acceptance_timeout',
                'escalation_retries' => $retries + 1,
            ], departmentId: $chat->department_id);

            $notificationDispatcher->send(
                $nextManager,
                $chat,
                NotificationTemplateSubject::NewManagerAssigned,
            );
            $auditLogger->record('chat.notification_sent', $chat, [
                'recipient_user_id' => $nextManager->id,
                'reason' => 'chat_reassigned',
            ], departmentId: $chat->department_id);

            self::dispatch($chat->id, $nextManager->id, $assignmentToken)
                ->delay(now()->addSeconds($department->acceptance_timeout_seconds))
                ->afterCommit();

            return $chat;
        });

        if ($chat !== null) {
            broadcast(new JivoChatListUpdated($chat->id));
        }
    }

    /**
     * Снимает назначение с чата и фиксирует событие в аудите.
     *
     * @param  JivoChat  $chat  Чат, с которого снимается назначение.
     * @param  AuditLogger  $auditLogger  Логгер аудита.
     * @param  JivoSystemMessageService  $systemMessageService  Сервис системных сообщений.
     * @param  string  $reason  Причина снятия назначения.
     */
    private function markUnassigned(
        JivoChat $chat,
        AuditLogger $auditLogger,
        JivoSystemMessageService $systemMessageService,
        string $reason,
    ): void {
        $meta = $chat->meta ?? [];
        $meta['assignment_token'] = null;
        $previousManagerId = $chat->assigned_user_id;

        $chat->update([
            'assigned_user_id' => null,
            'status' => JivoChatStatus::Offline->value,
            'meta' => $meta,
        ]);
        $auditLogger->record('chat.unassigned', $chat, [
            'previous_user_id' => $previousManagerId,
            'reason' => $reason,
            'escalation_retries' => (int) ($meta['escalation_retries'] ?? 0),
        ], departmentId: $chat->department_id);
        $systemMessageService->create($chat, 'К чату автоматически подключился бот');

        $message = $chat->messages()
            ->where('direction', 'incoming')
            ->latest('id')
            ->value('text');

        ProcessBotConversation::dispatch($chat->id, is_string($message) ? $message : '');
    }
}
