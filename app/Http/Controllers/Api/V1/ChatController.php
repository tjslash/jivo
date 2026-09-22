<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\JivoChat;
use App\Services\Jivo\JivoChatService;
use Illuminate\Http\JsonResponse;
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
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->chatService->getLatestChats(),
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
}
