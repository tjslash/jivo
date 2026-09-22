<?php

namespace App\Services\Jivo;

use App\Models\JivoChat;
use App\Models\JivoMessage;
use Illuminate\Support\Facades\Http;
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

        JivoMessage::create([
            'jivo_chat_id' => $chat->id,
            'jivo_message_id' => $payload['message']['id'] ?? Str::uuid()->toString(),
            'text' => $messageText,
            'direction' => 'incoming',
            'timestamp' => $payload['message']['date'] ?? now()->timestamp,
            'meta' => $payload['sender'] ?? [],
        ]);
    }

    /**
     * Отправляет исходящее сообщение через Chat API Jivo.
     *
     * @param  JivoChat  $chat  Чат, в который отправляется сообщение.
     * @param  string  $text  Текст сообщения.
     * @param  array<string, mixed>  $agent  Данные оператора-отправителя.
     */
    public function send(JivoChat $chat, string $text, array $agent = []): void
    {
        $publicId = $chat->meta['public_id'] ?? config('services.jivo.public_id');
        $randomString = config('services.jivo.random_string');
        $messageId = Str::uuid()->toString();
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

        $response = Http::post(
            "https://wh.jivosite.com/{$randomString}/{$publicId}",
            $payload,
        );

        if (! $response->successful()) {
            return;
        }

        JivoMessage::create([
            'jivo_chat_id' => $chat->id,
            'jivo_message_id' => $messageId,
            'text' => $text,
            'direction' => 'outgoing',
            'timestamp' => $timestamp,
            'meta' => ['agent' => $agent],
        ]);
    }
}
