<?php

namespace App\Enums;

enum ChatListPeriod: string
{
    case Today = 'today';

    case Yesterday = 'yesterday';

    case ThreeDays = '3_days';

    case Week = 'week';

    case Month = 'month';

    case ThreeMonths = '3_months';

    case SixMonths = '6_months';

    case Year = 'year';

    case All = 'all';
}
