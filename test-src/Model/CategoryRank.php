<?php

declare(strict_types=1);

namespace App\Model;

enum CategoryRank: int
{
    case Standard = 0;
    case Featured = 7;
}
