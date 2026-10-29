<?php

namespace App\Enums;

enum CrmRequestStatus: string
{
    /**
     * Статус: в ожидании.
     */
    case Pending = 'pending';

    /**
     * Статус: отправлено.
     */
    case Sent = 'sent';

    /**
     * Статус: ошибка.
     */
    case Failed = 'failed';
}
