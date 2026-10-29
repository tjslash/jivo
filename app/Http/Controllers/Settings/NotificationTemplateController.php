<?php

namespace App\Http\Controllers\Settings;

use App\Enums\NotificationTemplateSubject;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SaveNotificationTemplateRequest;
use App\Logging\AuditLogger;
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
     *
     * @param  SaveNotificationTemplateRequest  $request  Проверенные данные шаблона.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function store(
        SaveNotificationTemplateRequest $request,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $template = NotificationTemplate::query()->create($request->validated());
        $auditLogger->record('notification_template.created', $template, [
            'subject' => $template->subject->value,
            'channel' => $template->channel->value,
        ]);

        return response()->json(['template' => $this->present($template)], 201);
    }

    /**
     * Изменяет шаблон оповещения.
     *
     * @param  SaveNotificationTemplateRequest  $request  Проверенные данные шаблона.
     * @param  NotificationTemplate  $notificationTemplate  Изменяемый шаблон.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function update(
        SaveNotificationTemplateRequest $request,
        NotificationTemplate $notificationTemplate,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $notificationTemplate->update($request->validated());
        $auditLogger->record('notification_template.updated', $notificationTemplate, [
            'changed_fields' => array_keys($notificationTemplate->getChanges()),
        ]);
        $notificationTemplate->refresh();

        return response()->json([
            'template' => $this->present($notificationTemplate),
        ]);
    }

    /**
     * Удаляет шаблон оповещения.
     *
     * @param  NotificationTemplate  $notificationTemplate  Удаляемый шаблон.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function destroy(
        NotificationTemplate $notificationTemplate,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $auditLogger->record('notification_template.deleted', $notificationTemplate, [
            'subject' => $notificationTemplate->subject->value,
            'channel' => $notificationTemplate->channel->value,
        ]);
        $notificationTemplate->delete();

        return response()->json(['message' => 'Шаблон оповещения удалён.']);
    }

    /**
     * Формирует представление шаблона для интерфейса.
     *
     * @param  NotificationTemplate  $template  Шаблон для представления.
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
