<?php

declare(strict_types=1);

namespace App\Model;

use Freshsauce\Model\AttributeCast;

/** @implements AttributeCast<CategoryCode> */
final class CategoryCodeCast implements AttributeCast
{
    public function fromDatabase(mixed $value): CategoryCode
    {
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Expected a stored code.');
        }

        return new CategoryCode(strtoupper($value));
    }

    public function toDatabase(mixed $value): string
    {
        return strtolower($value->value);
    }
}
