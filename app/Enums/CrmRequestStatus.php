<?php

namespace App\Enums;

enum CrmRequestStatus: string
{
    case Pending = 'pending';

    case Sent = 'sent';

    case Failed = 'failed';
}
