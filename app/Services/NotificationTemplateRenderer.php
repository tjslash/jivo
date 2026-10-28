<?php

namespace App\Services;

use App\Models\NotificationTemplate;

class NotificationTemplateRenderer
{
    /**
     * Подставляет переданные значения в известные плейсхолдеры шаблона.
     *
     * @param  array<string, int|float|string|null>  $values  Значения клиентских, канальных и менеджерских данных.
     * @return string Сформированный текст уведомления.
     */
    public function render(NotificationTemplate $template, array $values): string
    {
        $replacements = [];

        foreach (['client_name', 'channel', 'minutes', 'user_name'] as $placeholder) {
            if (array_key_exists($placeholder, $values)) {
                $replacements['{'.$placeholder.'}'] = (string) ($values[$placeholder] ?? '');
            }
        }

        return strtr($template->body, $replacements);
    }
}
