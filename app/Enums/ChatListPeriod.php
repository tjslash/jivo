<?php

namespace App\Enums;

enum ChatListPeriod: string
{
    /**
     * Период: сегодня.
     */
    case Today = 'today';

    /**
     * Период: вчера.
     */
    case Yesterday = 'yesterday';

    /**
     * Период: последние 3 дня.
     */
    case ThreeDays = '3_days';

    /**
     * Период: последняя неделя.
     */
    case Week = 'week';

    /**
     * Период: последний месяц.
     */
    case Month = 'month';

    /**
     * Период: последние 3 месяца.
     */
    case ThreeMonths = '3_months';

    /**
     * Период: последние 6 месяцев.
     */
    case SixMonths = '6_months';

    /**
     * Период: последний год.
     */
    case Year = 'year';

    /**
     * Период: все время.
     */
    case All = 'all';
}
