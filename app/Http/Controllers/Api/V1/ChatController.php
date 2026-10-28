<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\JivoChatListUpdated;
use App\Http\Requests\Jivo\CloseJivoChatRequest;
use App\Http\Requests\Jivo\RequestJivoChatRatingRequest;
use App\Logging\AuditLogger;
use App\Models\JivoChat;
use App\Models\User;
use App\Services\Jivo\JivoChatProcessor;
use App\Services\Jivo\JivoChatService;
use App\Services\Jivo\JivoSystemMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Предоставляет список чатов для интерфейса оператора.
 */
class ChatController extends Controller
{
    /**
     * Создаёт контроллер списка чатов.
     *
     * @param  JivoChatService  $chatService  Сервис работы с чатами Jivo.
     */
    public function __construct(
        private readonly JivoChatService $chatService,
    ) {}

    /**
     * Возвращает последние чаты вместе с данными клиентов.
     *
     * @param  Request  $request  HTTP-запрос.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return response()->json([
            'data' => $this->chatService->getLatestChats($user),
        ]);
    }

    /**
     * Возвращает сообщения указанного чата.
     *
     * @param  JivoChat  $chat  Чат, сообщения которого запрашиваются.
     */
    public function messages(JivoChat $chat): JsonResponse
    {
        return response()->json([
            'data' => $this->chatService->getChatMessages($chat),
        ]);
    }

    /**
     * Принимает чат назначенным менеджером и останавливает эскалацию.
     *
     * @param  Request  $request  HTTP-запрос менеджера.
     * @param  JivoChat  $chat  Принимаемый чат.
     */
    public function accept(
        Request $request,
        JivoChat $chat,
        AuditLogger $auditLogger,
        JivoSystemMessageService $systemMessageService,
    ): JsonResponse {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $accepted = DB::transaction(function () use ($chat, $user): bool {
            $lockedChat = JivoChat::query()
                ->lockForUpdate()
                ->findOrFail($chat->id);

            if ($lockedChat->status !== 'active' || $lockedChat->assigned_user_id !== $user->id) {
                return false;
            }

            $lockedChat->update([
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

            return true;
        });

        if (! $accepted) {
            return response()->json([
                'message' => 'Чат уже принят или назначен другому менеджеру.',
            ], 409);
        }

        $auditLogger->record('chat.accepted', $chat, [
            'status' => 'accepted',
            'accepted_at' => now()->toIso8601String(),
        ], $user, $chat->department_id);
        $systemMessageService->create($chat, sprintf('Сотрудник %s принял чат', $user->name));

        broadcast(new JivoChatListUpdated($chat->id));

        return response()->json(['result' => 'ok']);
    }

    /**
     * Закрывает выбранный чат в Jivo и локальном хранилище.
     *
     * @param  CloseJivoChatRequest  $request  Проверенный запрос закрытия чата.
     * @param  JivoChat  $chat  Закрываемый чат.
     * @param  JivoChatProcessor  $processor  Обработчик событий Jivo.
     */
    public function close(
        CloseJivoChatRequest $request,
        JivoChat $chat,
        JivoChatProcessor $processor,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $wasClosed = $chat->status === 'closed';
        $previousStatus = $chat->status;
        $processor->close($chat, $user);

        if (! $wasClosed && $chat->fresh()->status === 'closed') {
            $auditLogger->record('chat.closed', $chat, [
                'previous_status' => $previousStatus,
                'status' => 'closed',
            ], $request->user(), $chat->department_id);
        }

        return response()->json([
            'result' => 'ok',
        ]);
    }

    /**
     * Отправляет в Jivo событие INIT_RATE для выбранного чата.
     *
     * @param  RequestJivoChatRatingRequest  $request  Проверенный запрос оценки чата.
     * @param  JivoChat  $chat  Чат, для которого запрашивается оценка.
     * @param  JivoChatProcessor  $processor  Обработчик событий Jivo.
     */
    public function requestRating(
        RequestJivoChatRatingRequest $request,
        JivoChat $chat,
        JivoChatProcessor $processor,
        JivoSystemMessageService $systemMessageService,
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $processor->requestRating($chat);
        $systemMessageService->create($chat, sprintf('Сотрудник %s запросил оценку', $user->name));

        return response()->json([
            'result' => 'ok',
        ]);
    }
}
