<?php

namespace App\Jobs;

use App\Enums\NotificationTemplateSubject;
use App\Events\JivoChatListUpdated;
use App\Models\JivoChat;
use App\Services\Distribution\DistributionRuleEngine;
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

    public function __construct(
        public int $chatId,
        public int $assignedUserId,
        public string $assignmentToken,
    ) {}

    /**
     * Переназначает чат следующему менеджеру, если текущий не принял его вовремя.
     */
    public function handle(
        DistributionRuleEngine $distributionRuleEngine,
        JivoChatNotificationDispatcher $notificationDispatcher,
    ): void {
        $chat = DB::transaction(function () use ($distributionRuleEngine, $notificationDispatcher): ?JivoChat {
            $chat = JivoChat::query()
                ->lockForUpdate()
                ->find($this->chatId);

            if (
                $chat === null
                || $chat->status !== 'active'
                || $chat->assigned_user_id !== $this->assignedUserId
                || ($chat->meta['assignment_token'] ?? null) !== $this->assignmentToken
            ) {
                return null;
            }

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

                $this->markUnassigned($chat);

                return $chat;
            }

            $meta = $chat->meta ?? [];
            $retries = (int) ($meta['escalation_retries'] ?? 0);
            $assignedUserIds = $meta['assignment_user_ids'] ?? [$this->assignedUserId];
            $assignedUserIds = is_array($assignedUserIds)
                ? array_values(array_unique(array_map('intval', $assignedUserIds)))
                : [$this->assignedUserId];

            if ($retries >= $department->manager_search_retries) {
                $this->markUnassigned($chat);

                return $chat;
            }

            $nextManager = $distributionRuleEngine->findNextAvailableManager($chat, $assignedUserIds);

            if ($nextManager === null) {
                $this->markUnassigned($chat);

                return $chat;
            }

            $assignmentToken = Str::uuid()->toString();
            $meta['escalation_retries'] = $retries + 1;
            $meta['assignment_user_ids'] = [...$assignedUserIds, $nextManager->id];
            $meta['assignment_token'] = $assignmentToken;

            $chat->update([
                'assigned_user_id' => $nextManager->id,
                'meta' => $meta,
            ]);

            $notificationDispatcher->send(
                $nextManager,
                $chat,
                NotificationTemplateSubject::NewManagerAssigned,
            );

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
     * Снимает назначение с чата, для которого больше нет попыток или кандидатов.
     */
    private function markUnassigned(JivoChat $chat): void
    {
        $meta = $chat->meta ?? [];
        $meta['assignment_token'] = null;

        $chat->update([
            'assigned_user_id' => null,
            'status' => 'offline',
            'meta' => $meta,
        ]);
    }
}
