<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\JivoMessageDirection;
use App\Enums\JivoMessageStatus;
use App\Events\JivoChatMessageReceived;
use App\Events\JivoMessageSendRequested;
use App\Events\JivoWebhookReceived;
use App\Http\Requests\Jivo\HandleJivoWebhookRequest;
use App\Http\Requests\Jivo\ReceiveJivoChatMessageRequest;
use App\Http\Requests\Jivo\SendJivoMessageRequest;
use App\Models\JivoChat;
use App\Models\JivoMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Обрабатывает входящие webhook-события Jivo.
 */
class JivoController extends Controller
{
    /**
     * Принимает webhook, логирует payload и запускает обработку события.
     *
     * @param  HandleJivoWebhookRequest  $request  Проверенный входящий HTTP-запрос от Jivo.
     * @return JsonResponse Ответ, подтверждающий успешный приём события.
     */
    public function handle(HandleJivoWebhookRequest $request): JsonResponse
    {
        $payload = $request->all();
        $event = $payload['event'] ?? null;

        Log::channel('jivo')->info('Jivo Webhook Received', [
            'event' => $event,
            'payload' => $payload,
        ]);

        event(new JivoWebhookReceived($payload));

        return response()->json([
            'result' => 'ok',
        ], 200);
    }

    /**
     * Принимает входящее сообщение из Chat API Jivo и запускает его обработку.
     *
     * @param  ReceiveJivoChatMessageRequest  $request  Проверенный HTTP-запрос с данными отправителя и сообщения.
     * @param  string  $publicId  Публичный идентификатор канала Jivo.
     * @return JsonResponse JSON-ответ с результатом обработки запроса.
     */
    public function receive(ReceiveJivoChatMessageRequest $request, string $publicId): JsonResponse
    {
        $payload = $request->all();

        Log::channel('jivo')->info('Jivo Chat API incoming', $payload);

        event(new JivoChatMessageReceived($payload, $publicId));

        return response()->json([
            'result' => 'ok',
        ]);
    }

    /**
     * Запускает асинхронную отправку сообщения через Chat API Jivo.
     *
     * @param  JivoChat  $chat  Чат, в который отправляется сообщение.
     * @return JsonResponse Ответ о постановке сообщения в обработку.
     */
    public function sendToJivo(SendJivoMessageRequest $request, JivoChat $chat): JsonResponse
    {
        $validated = $request->validated();
        $type = $validated['type'] ?? 'TEXT';
        $hasFile = $request->hasFile('file');

        $fileData = [];
        if ($hasFile) {
            $uploadedFile = $request->file('file');
            $extension = strtolower($uploadedFile->getClientOriginalExtension());
            $baseName = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
            $baseName = Str::of($baseName)->replaceMatches('/[^\pL\pN._-]+/u', '_')->trim('_')->toString() ?: 'file';
            $hash = hash_file('md5', $uploadedFile->getRealPath());

            if ($hash === false) {
                throw new \RuntimeException('Не удалось вычислить контрольную сумму файла.');
            }

            $storedName = "{$type}_{$hash}_{$baseName}.{$extension}";
            $directory = 'jivo/'.now()->format('Y-m-d');
            $path = Storage::disk('public')->putFileAs($directory, $uploadedFile, $storedName);

            if ($path === false) {
                throw new \RuntimeException('Не удалось сохранить файл сообщения.');
            }

            $fileData = [
                'file' => Storage::disk('public')->url($path),
                'fileName' => $uploadedFile->getClientOriginalName(),
                'file_size' => $uploadedFile->getSize(),
                'mime_type' => $uploadedFile->getMimeType(),
            ];
        }

        $message = $chat->messages()->create([
            'jivo_chat_id' => $chat->jivo_chat_id,
            'type' => $type,
            'text' => $validated['text'] ?? null,
            'file' => $fileData['file'] ?? null,
            'fileName' => $fileData['fileName'] ?? null,
            'file_size' => $fileData['file_size'] ?? null,
            'mime_type' => $fileData['mime_type'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'direction' => 'outgoing',
            'timestamp' => now()->timestamp,
            'meta' => [],
        ]);

        event(new JivoMessageSendRequested(
            $chat,
            $message,
        ));

        return response()->json([
            'result' => 'ok',
            'message_id' => $message->id,
        ]);
    }

    /**
     * Запускает повторную отправку недоставленного сообщения.
     *
     * @param  JivoMessage  $message  Недоставленное сообщение.
     */
    public function retryMessage(JivoMessage $message): JsonResponse
    {
        abort_if(
            ! in_array($message->status, [JivoMessageStatus::Sended, JivoMessageStatus::Failed], true)
                || $message->direction !== JivoMessageDirection::Outgoing,
            422,
            'Сообщение уже доставлено или не является исходящим.'
        );

        if ($message->status === JivoMessageStatus::Failed) {
            $message->update(['status' => JivoMessageStatus::Sended]);
        }

        event(new JivoMessageSendRequested(
            $message->chat,
            $message
        ));

        return response()->json([
            'result' => 'ok',
        ]);
    }
}
