<?php

namespace App\Enums;

enum LinkStatus: string
{
    case Pending = 'pending';
    case Downloaded = 'downloaded';
    case Failed = 'failed';
}
