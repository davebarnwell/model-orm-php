<?php

declare(strict_types=1);

namespace Freshsauce\Model;

/**
 * Stateless conversion for non-null values. Models share one instance per class.
 *
 * @template T
 */
interface AttributeCast
{
    /** @return T */
    public function fromDatabase(mixed $value): mixed;

    /** @param T $value */
    public function toDatabase(mixed $value): int|float|string|bool|null;
}
