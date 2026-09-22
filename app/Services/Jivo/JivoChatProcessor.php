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
     * @param  string  $text  Текст сообщения.
     * @param  array<string, mixed>  $agent  Данные оператора-отправителя.
     * @param  JivoMessage|null  $message  Существующее сообщение для повторной отправки.
     */
    public function send(
        JivoChat $chat,
        string $text,
        array $agent = [],
        ?JivoMessage $message = null,
    ): void {
        $publicId = $chat->meta['public_id'] ?? config('services.jivo.public_id');
        $randomString = config('services.jivo.random_string');
        $messageId = $message?->jivo_message_id ?? Str::uuid()->toString();
        $timestamp = now()->timestamp;

        $payload = [
            'sender' => [
                'id' => $agent['id'] ?? 'agent_1',
                'name' => $agent['name'] ?? 'Operator',
                'photo' => $agent['photo'] ?? null,
            ],
            'recipient' => [
                'id' => $chat->jivo_client_id,
            ],
            'message' => [
                'type' => 'text',
                'id' => $messageId,
                'text' => $text,
                'date' => $timestamp,
            ],
        ];

        $message ??= JivoMessage::firstOrCreate(
            ['jivo_message_id' => $messageId],
            [
                'jivo_chat_id' => $chat->id,
                'text' => $text,
                'direction' => 'outgoing',
                'delivered' => false,
                'timestamp' => $timestamp,
                'meta' => ['agent' => $agent],
            ],
        );

        try {
            $response = Http::post(
                "https://joint.jivosite.com/{$randomString}/{$publicId}",
                $payload,
            );
        } catch (ConnectionException $exception) {
            Log::channel('jivo')->error('Jivo message delivery failed', [
                'message_id' => $message->id,
                'exception' => $exception->getMessage(),
            ]);

            $message->update(['delivered' => false]);
            broadcast(new JivoMessageCreated($message->fresh()));

            return;
        }

        $message->update([
            'delivered' => $response->successful(),
            'timestamp' => $timestamp,
            'meta' => ['agent' => $agent],
        ]);

        broadcast(new JivoMessageCreated($message->fresh()));
    }
}
