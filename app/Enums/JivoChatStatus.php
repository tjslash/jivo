<?php

namespace App\Enums;

enum JivoChatStatus: string
{
    /**
     * Статус: активный: чат в работе или ожидает принятия.
     */
    case Active = 'active';

    /**
     * Статус: принят.
     */
    case Accepted = 'accepted';

    /**
     * Статус: оффлайн.
     */
    case Offline = 'offline';

    /**
     * Статус: закрыт.
     */
    case Closed = 'closed';

    /**
     * Статус: завершён.
     */
    case Finished = 'finished';

    /**
     * Возвращает название статуса для подсказки в списке чатов.
     */
    public function title(?int $assignedUserId): string
    {
        return match ($this) {
            self::Active => $assignedUserId === null
                ? 'Идёт поиск менеджера для назначения'
                : 'Требуется принять чат',
            self::Accepted => 'В работе',
            self::Offline => 'Ожидает назначения',
            self::Closed => 'Закрыт',
            self::Finished => 'Завершён',
        };
    }
}
