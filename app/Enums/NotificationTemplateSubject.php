<?php

namespace App\Enums;

enum NotificationTemplateSubject: string
{
    /**
     * Уведомление о новом чате.
     */
    case NewChat = 'Новый чат';

    /**
     * Напоминание о чате, который ожидает ответа.
     */
    case UnansweredChatReminder = 'Напоминание о неотвеченном чате';

    /**
     * Уведомление о назначении нового менеджера системой.
     */
    case NewManagerAssigned = 'Системой назначен новый менеджер';

    /**
     * Возвращает допустимые значения темы.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            fn (self $subject): string => $subject->value,
            self::cases(),
        );
    }

    /**
     * Возвращает темы для выбора в интерфейсе.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $subject): array => [
                'value' => $subject->value,
                'label' => $subject->value,
            ],
            self::cases(),
        );
    }
}
