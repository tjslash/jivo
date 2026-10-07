<?php

namespace App\Services\Jivo;

use App\Events\JivoMessageCreated;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Выполняет бизнес-обработку входящих сообщений Chat API Jivo.
 */
class JivoChatProcessor
{
    /**
     * Сохраняет входящее сообщение и связывает его с чатом.
     *
     * @param  array  $payload  Данные входящего сообщения.
     * @param  string  $publicId  Публичный идентификатор канала Jivo.
     */
    public function handle(array $payload, string $publicId): void
    {
        $sender = $payload['sender'] ?? [];
        $senderId = $sender['id'] ?? null;
        $jivoChatId = $payload['chat_id'] ?? null;
        $messageText = $payload['message']['text'] ?? null;

        if (! is_scalar($senderId) || ! is_scalar($jivoChatId)
            || (string) $senderId === ''
            || ! preg_match('/^[0-9]+$/D', (string) $jivoChatId)) {
            Log::channel('jivo')->warning('Incoming Jivo Chat API message has no valid client or chat ID', [
                'sender_id' => $senderId,
                'chat_id' => $jivoChatId,
            ]);

            return;
        }

        $client = JivoClient::updateOrCreate(
            ['jivo_client_id' => (string) $senderId],
            [
                'name' => $sender['name'] ?? null,
                'has_contacts' => (bool) ($sender['has_contacts'] ?? false),
            ],
        );

        $chat = JivoChat::firstOrCreate(
            ['jivo_chat_id' => (string) $jivoChatId],
            [
                'jivo_client_id' => $client->jivo_client_id,
                'client_id' => $client->id,
                'url' => $sender['url'] ?? null,
                'status' => 'active',
                'accepted_at' => now(),
                'meta' => ['public_id' => $publicId],
            ],
        );

        if (! is_string($messageText) || $messageText === '') {
            return;
        }

        $message = $chat->messages()->create([
            'jivo_chat_id' => $chat->jivo_chat_id,
            'type' => $payload['message']['type'] ?? 'TEXT',
            'text' => $messageText,
            'direction' => 'incoming',
            'timestamp' => $payload['message']['timestamp'] ?? now()->timestamp,
            'sender_id' => (string) $senderId,
            'sender_name' => $sender['name'] ?? null,
            'meta' => [],
        ]);

        broadcast(new JivoMessageCreated($message->fresh()));
    }

    /**
     * Отправляет исходящее сообщение через Chat API Jivo.
     *
     * @param  JivoChat  $chat  Чат, в который отправляется сообщение.
     * @param  JivoMessage|null  $message  Существующее сообщение для повторной отправки.
     */
    public function send(
        JivoChat $chat,
        JivoMessage $message,
    ): void {
        if ((string) $message->chat_id !== (string) $chat->id) {
            throw new RuntimeException('Сообщение не принадлежит указанному чату.');
        }

        $client = $chat->client;

        if ($client === null) {
            throw new RuntimeException('У чата отсутствует связанный клиент Jivo.');
        }

        $payload = [
            'id' => (string) $message->id,
            'client_id' => (string) $client->jivo_client_id,
            'chat_id' => (string) $chat->jivo_chat_id,
            'message' => [
                'type' => 'TEXT',
                'text' => $message->text,
                'timestamp' => $message->timestamp,
            ],
            'event' => 'BOT_MESSAGE',
        ];

        Log::channel('jivo')->info('Jivo Webhook Sending', [
            'event' => $payload['event'],
            'payload' => $payload,
        ]);

        if (app()->environment('production')) {
            try {
                $provider_id = config('services.jivo.provider_id');
                $bot_token = config('services.jivo.bot_token');
                $response = Http::post(
                    "https://bot.jivosite.com/webhooks/{$provider_id}/{$bot_token}",
                    $payload,
                );

                $message->update(['delivered' => $response->successful()]);
            } catch (ConnectionException $exception) {
                Log::channel('jivo')->error('Jivo message delivery failed', [
                    'message_id' => $message->id,
                    'exception' => $exception->getMessage(),
                ]);

                $message->update(['delivered' => false]);
                broadcast(new JivoMessageCreated($message->fresh()));

                return;
            }
        }

        broadcast(new JivoMessageCreated($message->fresh()));
    }
}
