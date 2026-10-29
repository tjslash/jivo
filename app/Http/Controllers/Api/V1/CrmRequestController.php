<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CrmRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCrmRequestRequest;
use App\Jobs\SendCrmRequest;
use App\Logging\AuditLogger;
use App\Models\CrmRequest;
use App\Models\JivoChat;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class CrmRequestController extends Controller
{
    /**
     * Сохраняет обращение в БД и ставит его асинхронную отправку в CRM в очередь.
     *
     * @param  StoreCrmRequestRequest  $request  Проверенные данные обращения.
     * @param  JivoChat  $chat  Чат, из которого создаётся обращение.
     * @param  AuditLogger  $auditLogger  Журнал действий.
     */
    public function store(StoreCrmRequestRequest $request, JivoChat $chat, AuditLogger $auditLogger): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $existingSentRequest = $chat
            ->crmRequests()
            ->where('status', CrmRequestStatus::Sent->value)
            ->latest()
            ->first();

        if ($existingSentRequest !== null) {
            return response()->json([
                'message' => 'Для этого чата уже создано и отправлено обращение в CRM.',
                'status' => CrmRequestStatus::Sent->value,
                'request_id' => $this->extractRequestId($existingSentRequest),
            ], 409);
        }

        $crmRequest = CrmRequest::query()->create([
            ...$request->validated(),
            'chat_id' => $chat->id,
            'client_id' => $chat->client_id,
            'user_id' => $user->id,
            'title' => 'Обращение в Jivo №'.$chat->jivo_chat_id,
            'status' => CrmRequestStatus::Pending,
        ]);

        Log::info('Создано обращение в CRM', [
            'crm_request_id' => $crmRequest->id,
            'chat_id' => $chat->id,
            'user_id' => $user->id,
            'data' => $crmRequest->only(['phone', 'name', 'title', 'city', 'email', 'comment']),
        ]);

        $auditLogger->record('chat.crm_request_created', $chat, [
            'crm_request_id' => $crmRequest->id,
            'title' => $crmRequest->title,
        ], $user, $chat->department_id);

        SendCrmRequest::dispatch($crmRequest->id)->afterCommit();

        return response()->json([
            'result' => 'ok',
            'status' => CrmRequestStatus::Pending->value,
            'data' => ['id' => $crmRequest->id, 'title' => $crmRequest->title],
            'request_id' => $crmRequest->id,
        ], 201);
    }

    /**
     * Возвращает текущий статус обращения для чата.
     *
     * @param  JivoChat  $chat  Чат, для которого проверяется состояние обращения.
     */
    public function status(JivoChat $chat): JsonResponse
    {
        $crmRequest = $chat->crmRequests()->latest()->first();

        return response()->json([
            'status' => $crmRequest?->status->value ?? 'none',
            'request_id' => $crmRequest === null ? null : $this->extractRequestId($crmRequest),
            'crm_url' => $crmRequest !== null && $crmRequest->status === CrmRequestStatus::Sent
                ? rtrim((string) config('services.crm.url'), '/').'/edm/appeals-item/'.$this->extractRequestId($crmRequest)
                : null,
        ]);
    }

    /**
     * Извлекает идентификатор обращения из ответа CRM.
     *
     * @param  CrmRequest  $crmRequest  Сущность обращения.
     */
    protected function extractRequestId(CrmRequest $crmRequest): int|string|null
    {
        $response = $crmRequest->response;

        if (is_array($response)) {
            foreach (['id', 'request_id', 'crm_request_id'] as $key) {
                if (array_key_exists($key, $response) && $response[$key] !== null && $response[$key] !== '') {
                    return $response[$key];
                }
            }
        }

        return $crmRequest->id;
    }
}
