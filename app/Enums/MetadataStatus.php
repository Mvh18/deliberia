<?php

namespace App\Enums;

enum MetadataStatus: string
{
    case Pending = 'pending';
    case Fetched = 'fetched';
    case Failed = 'failed';
    case NotApplicable = 'not_applicable';
}
