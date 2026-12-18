<?php

declare(strict_types=1);

namespace Freshsauce\Model;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class CastColumn
{
    public function __construct(public string $column, public Cast|string $cast)
    {
    }
}
