<?php

declare(strict_types=1);

namespace Freshsauce\Model\Internal;

/** @internal Keeps an object cast assignable when its serialiser produces a list or scalar. */
final readonly class JsonSnapshot implements \JsonSerializable
{
    public function __construct(private mixed $value)
    {
    }

    public function jsonSerialize(): mixed
    {
        return $this->value;
    }
}
