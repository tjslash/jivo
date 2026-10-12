<?php

namespace App\Enums;

enum UserStatus: string
{
    /**
     * Доступен
     */
    case Available = 'available';

    /**
     * Пауза
     */
    case Pause = 'pause';

    /**
     * Отпуск
     */
    case Vacation = 'vacation';

    /**
     * Больничный
     */
    case Sick = 'sick';
}
