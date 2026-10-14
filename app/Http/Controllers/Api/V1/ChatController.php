<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\JivoChat;
use App\Models\User;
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
     * @return JsonResponse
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
     * @return JsonResponse
     */
    public function messages(JivoChat $chat): JsonResponse
    {
        return response()->json([
            'data' => $this->chatService->getChatMessages($chat),
        ]);
    }
}
