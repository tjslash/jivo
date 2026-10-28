<?php

namespace App\Enums;

enum JivoChatStatus: string
{
    case Active = 'active';

    case Accepted = 'accepted';

    case Offline = 'offline';

    case Closed = 'closed';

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
