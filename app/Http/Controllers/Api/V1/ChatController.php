<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\JivoChatStatus;
use App\Enums\JivoChatTransferReason;
use App\Events\JivoChatListUpdated;
use App\Http\Requests\Api\V1\ChatListRequest;
use App\Http\Requests\Jivo\CloseJivoChatRequest;
use App\Http\Requests\Jivo\RequestJivoChatRatingRequest;
use App\Http\Requests\Jivo\TransferJivoChatRequest;
use App\Logging\AuditLogger;
use App\Models\JivoChat;
use App\Models\User;
use App\Services\Jivo\JivoChatProcessor;
use App\Services\Jivo\JivoChatService;
use App\Services\Jivo\JivoChatTransferService;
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
     * @param  ChatListRequest  $request  Проверенный запрос списка чатов.
     */
    public function index(ChatListRequest $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $validated = $request->validated();
        $filters = [
            'status' => $validated['status'] ?? '',
            'channel' => $validated['channel'] ?? '',
            'period' => $validated['period'] ?? '',
            'search' => $validated['search'] ?? '',
        ];
        $chats = $this->chatService->getLatestChats(
            $user,
            $filters,
            (int) ($validated['page'] ?? 1),
        );

        return response()->json([
            'data' => $chats->items(),
            'meta' => [
                'current_page' => $chats->currentPage(),
                'per_page' => $chats->perPage(),
                'has_more' => $chats->hasMorePages(),
            ],
        ]);
    }

    /**
     * Возвращает данные активного чата для прямого открытия из дашборда.
     *
     * @param  Request  $request  HTTP-запрос пользователя.
     * @param  JivoChat  $chat  Открываемый чат.
     */
    public function activeSummary(Request $request, JivoChat $chat): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json([
            'data' => $this->chatService->getActiveChatSummary($user, $chat),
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

            $canAcceptAssignedChat = $lockedChat->status === JivoChatStatus::Active->value
                && $lockedChat->assigned_user_id === $user->id;
            $canAcceptUnassignedChat = $lockedChat->status === JivoChatStatus::Offline->value
                && $lockedChat->assigned_user_id === null;

            if (! $canAcceptAssignedChat && ! $canAcceptUnassignedChat) {
                return false;
            }

            $lockedChat->update([
                'status' => JivoChatStatus::Accepted->value,
                'assigned_user_id' => $user->id,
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
            'status' => JivoChatStatus::Accepted->value,
            'accepted_at' => now()->toIso8601String(),
        ], $user, $chat->department_id);
        $systemMessageService->create($chat, sprintf('Сотрудник %s принял чат', $user->name));

        broadcast(new JivoChatListUpdated($chat->id));

        return response()->json(['result' => 'ok']);
    }

    /**
     * Возвращает причины передачи и рекомендованных менеджеров для чата.
     *
     * @param  Request  $request  HTTP-запрос менеджера.
     * @param  JivoChat  $chat  Чат для передачи.
     * @param  JivoChatTransferService  $transferService  Сервис передачи чатов.
     */
    public function transferOptions(
        Request $request,
        JivoChat $chat,
        JivoChatTransferService $transferService,
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json([
            'reasons' => JivoChatTransferReason::options(),
            'managers' => $transferService->recommendedManagers($user, $chat)
                ->map(fn (User $manager): array => [
                    'id' => $manager->id,
                    'name' => $manager->name,
                    'active_chats_count' => (int) $manager->getAttribute('active_chats_count'),
                ])
                ->values(),
        ]);
    }

    /**
     * Передаёт назначенный чат выбранному менеджеру.
     *
     * @param  TransferJivoChatRequest  $request  Проверенный запрос передачи чата.
     * @param  JivoChat  $chat  Передаваемый чат.
     * @param  JivoChatTransferService  $transferService  Сервис передачи чатов.
     */
    public function transfer(
        TransferJivoChatRequest $request,
        JivoChat $chat,
        JivoChatTransferService $transferService,
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validated();
        $transferred = $transferService->transfer(
            $chat,
            $user,
            (int) $validated['manager_id'],
            JivoChatTransferReason::from($validated['reason']),
            $validated['comment'] ?? null,
        );

        if (! $transferred) {
            return response()->json([
                'message' => 'Чат изменён или выбранный менеджер больше недоступен для передачи.',
            ], 409);
        }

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

        $wasClosed = $chat->status === JivoChatStatus::Closed->value;
        $previousStatus = $chat->status;
        $processor->close($chat, $user);

        if (! $wasClosed && $chat->fresh()->status === JivoChatStatus::Closed->value) {
            $auditLogger->record('chat.closed', $chat, [
                'previous_status' => $previousStatus,
                'status' => JivoChatStatus::Closed->value,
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
