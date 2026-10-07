<?php

namespace App\Services\Jivo;

use App\Events\JivoMessageCreated;
use App\Models\JivoChat;
use App\Models\JivoMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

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
        $senderId = $payload['sender']['id'];
        $messageText = $payload['message']['text'] ?? null;

        $chat = JivoChat::firstOrCreate(
            ['jivo_client_id' => $senderId],
            [
                'status' => 'active',
                'accepted_at' => now(),
                'meta' => ['public_id' => $publicId],
            ]
        );

        if (! $messageText) {
            return;
        }

        $message = JivoMessage::create([
            'jivo_chat_id' => $chat->id,
            'jivo_message_id' => $payload['message']['id'] ?? Str::uuid()->toString(),
            'text' => $messageText,
            'direction' => 'incoming',
            'delivered' => true,
            'timestamp' => $payload['message']['date'] ?? now()->timestamp,
            'meta' => $payload['sender'] ?? [],
        ]);

        broadcast(new JivoMessageCreated($message));
    }

    /**
     * Отправляет исходящее сообщение через Chat API Jivo.
     *
     * @param  JivoChat  $chat  Чат, в который отправляется сообщение.
     * @param  JivoMessage|null  $message  Существующее сообщение для повторной отправки.
     */
    public function send(
        JivoChat $chat,
        ?JivoMessage $message = null,
    ): void {
        $payload = [
            'id' => (string)$message->id,
            'client_id' => (string)$chat->client->jivo_client_id,
            'chat_id' => (string)$chat->jivo_chat_id,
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

        // try {
            $response = Http::post(
                "https://bot.jivosite.com/webhooks/WHox0CpLGeZ7CM5/dff5d3e42d736dbac210693fe2316aab",
                $payload,
            );
            Log::channel('jivo')->info('Jivo Webhook Sended', [
                'event' => $payload['event'],
                'payload' => $payload,
                'response' => $response
            ]);
        // } catch (ConnectionException $exception) {
        //     Log::channel('jivo')->error('Jivo message delivery failed', [
        //         'message_id' => $message->id,
        //         'exception' => $exception->getMessage(),
        //     ]);

        //     // $message->update(['delivered' => false]);
        //     broadcast(new JivoMessageCreated($message->fresh()));

        //     return;
        // }

        // $message->update([
        //     'delivered' => $response->successful(),
        //     'timestamp' => $timestamp,
        //     'meta' => ['agent' => $agent],
        // ]);

        broadcast(new JivoMessageCreated($message->fresh()));
    }
}
