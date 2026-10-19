<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Jivo\CloseJivoChatRequest;
use App\Http\Requests\Jivo\RequestJivoChatRatingRequest;
use App\Models\JivoChat;
use App\Models\User;
use App\Services\Jivo\JivoChatProcessor;
use App\Services\Jivo\JivoChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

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
    ): JsonResponse {
        $processor->close($chat);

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
    ): JsonResponse {
        $processor->requestRating($chat);

        return response()->json([
            'result' => 'ok',
        ]);
    }
}
