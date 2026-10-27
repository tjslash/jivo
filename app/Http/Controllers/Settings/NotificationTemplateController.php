<?php

namespace App\Http\Controllers\Settings;

use App\Enums\NotificationTemplateSubject;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SaveNotificationTemplateRequest;
use App\Models\NotificationTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class NotificationTemplateController extends Controller
{
    /**
     * Показывает страницу настройки шаблонов оповещений.
     */
    public function index(): View
    {
        return view('settings.notification-templates');
    }

    /**
     * Возвращает шаблоны оповещений в предсказуемом порядке.
     */
    public function data(): JsonResponse
    {
        $templates = NotificationTemplate::query()
            ->orderBy('subject')
            ->orderBy('channel')
            ->orderBy('id')
            ->get()
            ->map(fn (NotificationTemplate $template): array => $this->present($template));

        return response()->json([
            'templates' => $templates,
            'subjects' => NotificationTemplateSubject::options(),
        ]);
    }

    /**
     * Создаёт шаблон оповещения.
     */
    public function store(SaveNotificationTemplateRequest $request): JsonResponse
    {
        $template = NotificationTemplate::query()->create($request->validated());

        return response()->json(['template' => $this->present($template)], 201);
    }

    /**
     * Изменяет шаблон оповещения.
     */
    public function update(
        SaveNotificationTemplateRequest $request,
        NotificationTemplate $notificationTemplate,
    ): JsonResponse {
        $notificationTemplate->update($request->validated());
        $notificationTemplate->refresh();

        return response()->json([
            'template' => $this->present($notificationTemplate),
        ]);
    }

    /**
     * Удаляет шаблон оповещения.
     */
    public function destroy(NotificationTemplate $notificationTemplate): JsonResponse
    {
        $notificationTemplate->delete();

        return response()->json(['message' => 'Шаблон оповещения удалён.']);
    }

    /**
     * Формирует представление шаблона для интерфейса.
     *
     * @return array{id: int, channel: string, subject: string, body: string}
     */
    private function present(NotificationTemplate $template): array
    {
        return [
            'id' => $template->id,
            'channel' => $template->channel->value,
            'subject' => $template->subject->value,
            'body' => $template->body,
        ];
    }
}
