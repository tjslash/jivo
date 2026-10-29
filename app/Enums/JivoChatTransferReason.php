<?php

namespace App\Enums;

enum JivoChatTransferReason: string
{
    /**
     * Причина передачи чата: не профильный вопрос.
     */
    case NonProfileQuestion = 'Не профильный вопрос';

    /**
     * Причина передачи чата: клиент просит другого специалиста.
     */
    case ClientRequestedAnotherSpecialist = 'Клиент просит другого специалиста';

    /**
     * Причина передачи чата: менеджер перегружен.
     */
    case ManagerOverloaded = 'Менеджер перегружен';

    /**
     * Причина передачи чата: другое.
     */
    case Other = 'Другое';

    /**
     * Возвращает причины передачи для интерфейса.
     *
     * @return list<array{value: string, label: string}> Список допустимых причин.
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $reason): array => [
                'value' => $reason->value,
                'label' => $reason->value,
            ],
            self::cases(),
        );
    }
}
