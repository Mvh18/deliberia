<?php

namespace App\Enums;

enum AttemptResult: string
{
    case Solved = 'solved';
    case Partial = 'partial';
    case Failed = 'failed';
}
