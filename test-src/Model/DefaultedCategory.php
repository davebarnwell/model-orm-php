<?php

declare(strict_types=1);

namespace App\Model;

class DefaultedCategory extends TypedCategory
{
    protected static function defaultsForNewModel(): array
    {
        return [
            'quantity' => CategoryRank::Standard,
            'status' => CategoryStatus::Draft,
            'is_active' => true,
            'rating' => '4.5',
        ];
    }
}
