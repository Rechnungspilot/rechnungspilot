<?php

namespace App\Transactions\Enums;

enum Classification: string
{
    case Unclassified = 'unclassified';
    case Business = 'business';
    case Private = 'private';
}
