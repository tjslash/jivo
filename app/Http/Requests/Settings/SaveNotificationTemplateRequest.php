<?php

namespace App\Http\Requests\Settings;

use App\Enums\NotificationChannel;
use App\Enums\NotificationTemplateSubject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveNotificationTemplateRequest extends FormRequest
{
    /**
     * Проверяет право пользователя управлять шаблонами оповещений.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-notification-templates') ?? false;
    }

    /**
     * Возвращает правила проверки данных шаблона оповещения.
     *
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', 'string', Rule::enum(NotificationChannel::class)],
            'subject' => ['required', 'string', Rule::enum(NotificationTemplateSubject::class)],
            'body' => ['required', 'string'],
        ];
    }
}
