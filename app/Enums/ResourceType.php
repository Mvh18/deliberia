<?php

namespace App\Enums;

enum ResourceType: string
{
    case Video = 'video';
    case Article = 'article';
    case Course = 'course';
}
