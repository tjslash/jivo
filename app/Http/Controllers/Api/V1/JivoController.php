<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\JivoChatMessageReceived;
use App\Events\JivoMessageSendRequested;
use App\Events\JivoWebhookReceived;
use App\Models\JivoChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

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
        $eventName = $payload['event_name'] ?? null;

        Log::channel('jivo')->info('Jivo Webhook Received', [
            'event_name' => $eventName,
            'payload' => $payload,
        ]);

        event(new JivoWebhookReceived($payload));

        return response()->json([
            'result' => 'ok',
        ]);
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
                'error' => 'sender.id required'
            ], 400);
        }

        event(new JivoChatMessageReceived($payload, $publicId));

        return response()->json([
            'result' => 'ok'
        ]);
    }

    /**
     * Запускает асинхронную отправку сообщения через Chat API Jivo.
     *
     * @param  JivoChat  $chat  Чат, в который отправляется сообщение.
     * @param  string  $text  Текст сообщения.
     * @param  array<string, mixed>  $agent  Данные оператора-отправителя.
     * @return JsonResponse Ответ о постановке сообщения в обработку.
     */
    public function sendToJivo(JivoChat $chat, string $text, array $agent = []): JsonResponse
    {
        event(new JivoMessageSendRequested($chat, $text, $agent));

        return response()->json([
            'result' => 'ok',
        ]);
    }
}
