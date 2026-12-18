<?php

declare(strict_types=1);

namespace App\Model;

use Freshsauce\Model\AttributeCast;

/** @implements AttributeCast<list<string>> */
final class TagListCast implements AttributeCast
{
    /** @return list<string> */
    public function fromDatabase(mixed $value): array
    {
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Expected comma-separated tags.');
        }
        return $value === '' ? [] : explode(',', $value);
    }

    public function toDatabase(mixed $value): string
    {
        sort($value, SORT_STRING);
        return implode(',', $value);
    }
}
