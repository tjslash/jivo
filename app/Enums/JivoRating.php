<?php

namespace App\Enums;

enum JivoRating: string
{
    /**
     * Плохая оценка.
     */
    case Bad = 'bad';

    /**
     * Оценка ниже средней.
     */
    case BadNormal = 'badnormal';

    /**
     * Нормальная оценка.
     */
    case Normal = 'normal';

    /**
     * Оценка выше средней.
     */
    case GoodNormal = 'goodnormal';

    /**
     * Хорошая оценка.
     */
    case Good = 'good';
}
