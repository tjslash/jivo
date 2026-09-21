<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\JivoWebhookReceived;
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
}
