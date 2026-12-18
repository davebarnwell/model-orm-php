<?php

declare(strict_types=1);

namespace App\Model;

use Freshsauce\Model\AttributeCast;

/** @implements AttributeCast<string> */
final class LowercaseCast implements AttributeCast
{
    public function fromDatabase(mixed $value): string
    {
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Expected text.');
        }
        return $value;
    }

    public function toDatabase(mixed $value): string
    {
        return strtolower($value);
    }
}
