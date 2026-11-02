<?php

namespace App\Services;

use App\Ai\Agents\SupportBotAgent;
use App\Enums\BotSessionState;
use App\Enums\JivoMessageDirection;
use App\Enums\JivoMessageStatus;
use App\Events\JivoChatListUpdated;
use App\Logging\AuditLogger;
use App\Models\BotSession;
use App\Models\JivoChat;
use App\Models\JivoMessage;
use App\Services\Bot\BotTypingIndicator;
use App\Services\Jivo\JivoChatProcessor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class BotConversationService
{
    /**
     * Инициализирует сервис для обработки диалогов с ботом.
     *
     * @param  AuditLogger  $auditLogger  Логгер аудита для записи событий бота.
     * @param  BotTypingIndicator  $typingIndicator  Индикатор набора текста ботом.
     */
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly BotTypingIndicator $typingIndicator,
    ) {}

    /**
     * Обрабатывает сообщение клиента в рамках сессии бота.
     *
     * @param  JivoChat  $chat  Чат, в котором происходит диалог с ботом.
     * @param  string  $message  Сообщение клиента для обработки ботом.
     */
    public function respond(JivoChat $chat, string $message): void
    {
        // Если чат уже назначен оператору, бот не вмешивается.
        if ($chat->assigned_user_id !== null) {
            return;
        }

        $session = BotSession::query()->firstOrCreate(
            ['chat_id' => $chat->id],
            ['state' => BotSessionState::Discovery, 'context' => []],
        );
        if ($session->wasRecentlyCreated) {
            broadcast(new JivoChatListUpdated($chat->id));
        }

        $agent = new SupportBotAgent($chat, $this->auditLogger);

        $typingToken = $this->typingIndicator->start($chat);

        try {
            $response = $agent
                ->continueOrStart($session->conversation_id, $chat->client)
                ->prompt($this->prompt($chat, $session, $message));
        } catch (\Throwable $e) {
            throw new RuntimeException('Ошибка при обработке сообщения ботом.', 0, $e);
        } finally {
            $this->typingIndicator->stop($typingToken);
        }
        $data = $response->toArray();
        $nextState = BotSessionState::tryFrom((string) ($data['state'] ?? ''));

        // Если бот вернул корректное следующее состояние, обновляем его в сессии.
        if ($nextState !== null && $session->state->canTransitionTo($nextState)) {
            $session->state = $nextState;
        }

        $session->conversation_id = $agent->currentConversation();
        $session->last_intent = is_string($data['intent'] ?? null) ? $data['intent'] : null;
        $session->context = array_merge($session->context ?? [], [
            'last_summary' => $data['summary'] ?? null,
            'contact_requested' => $data['contact_requested'] ?? false,
        ]);
        $session->save();
        $this->auditLogger->record('bot.state_changed', $chat, [
            'state' => $session->state->value,
            'intent' => $session->last_intent,
        ], departmentId: $chat->department_id);

        $reply = trim((string) ($data['reply'] ?? ''));
        if ($reply === '') {
            Log::warning('AI-бот вернул пустой reply.', [
                'chat_id' => $chat->id,
                'text' => $response->text,
                'structured' => $data,
            ]);
            throw new RuntimeException('AI-бот вернул пустой ответ.');
        }

        $outgoing = DB::transaction(function () use ($chat, $reply): JivoMessage {
            return $chat->messages()->create([
                'jivo_chat_id' => $chat->jivo_chat_id,
                'type' => 'TEXT',
                'text' => $reply,
                'direction' => JivoMessageDirection::Outgoing,
                'status' => JivoMessageStatus::Sended,
                'sender_id' => 'bot',
                'sender_name' => 'Виртуальный помощник',
                'timestamp' => now()->timestamp,
                'meta' => ['source' => 'support_bot'],
            ]);
        });
        app(JivoChatProcessor::class)->send($chat, $outgoing);
        $this->auditLogger->record('bot.message_sent', $chat, [
            'message_id' => $outgoing->id,
            'state' => $session->state->value,
        ], departmentId: $chat->department_id);
    }

    /**
     * Формирует контекст запроса с текущим состоянием state machine.
     *
     * @param  JivoChat  $chat  Чат, в котором происходит диалог с ботом.
     * @param  BotSession  $session  Сессия бота для текущего чата.
     * @param  string  $message  Сообщение клиента для обработки ботом.
     * @return string Контекст запроса в формате JSON.
     */
    private function prompt(JivoChat $chat, BotSession $session, string $message): string
    {
        return json_encode([
            'state' => $session->state->value,
            'client' => [
                'name' => $chat->client?->name,
                'city' => $chat->client?->city,
                'phone' => $chat->client?->phone,
                'email' => $chat->client?->email,
            ],
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
