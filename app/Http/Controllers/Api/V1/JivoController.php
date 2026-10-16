<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\JivoMessageDirection;
use App\Enums\JivoMessageStatus;
use App\Events\JivoChatMessageReceived;
use App\Events\JivoMessageSendRequested;
use App\Events\JivoWebhookReceived;
use App\Models\JivoChat;
use App\Models\JivoMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Обрабатывает входящие webhook-события Jivo.
 */
class JivoController extends Controller
{
    /**
     * Принимает webhook, логирует payload и запускает обработку события.
     *
     * @param  Request  $request  Входящий HTTP-запрос с payload от Jivo.
     * @return JsonResponse Ответ, подтверждающий успешный приём события.
     */
    public function handle(Request $request): JsonResponse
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
     * @param  Request  $request  Входящий HTTP-запрос с данными отправителя и сообщения.
     * @param  string  $publicId  Публичный идентификатор канала Jivo.
     * @return JsonResponse JSON-ответ с результатом обработки запроса.
     */
    public function receive(Request $request, string $publicId): JsonResponse
    {
        $payload = $request->all();

        Log::channel('jivo')->info('Jivo Chat API incoming', $payload);

        if (! ($payload['sender']['id'] ?? null)) {
            return response()->json([
                'result' => 'fail',
                'error' => 'sender.id required',
            ], 400);
        }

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
     *
     * @throws ValidationException Если текст сообщения не указан или пуст.
     */
    public function sendToJivo(Request $request, JivoChat $chat): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:5000'],
        ]);

        $message = $chat->messages()->create([
            'jivo_chat_id' => $chat->jivo_chat_id,
            'type' => 'TEXT',
            'text' => $validated['text'],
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
            $message->status !== JivoMessageStatus::Sended || $message->direction !== JivoMessageDirection::Outgoing,
            422,
            'Сообщение уже доставлено или не является исходящим.'
        );

        event(new JivoMessageSendRequested(
            $message->chat,
            $message
        ));

        return response()->json([
            'result' => 'ok',
        ]);
    }
}
