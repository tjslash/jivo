<?php

namespace App\Enums;

enum JivoMessageDirection: string
{
    /**
     * Входящее
     */
    case Incoming = 'incoming';

    /**
     * Исходящее
     */
    case Outgoing = 'outgoing';

    /**
     * Системное
     */
    case System = 'system';
}
