<?php

declare(strict_types=1);

namespace Freshsauce\Model;

/** Columns a concrete model accepts through create() and fill(). */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Fillable
{
    /** @var list<string> */
    public array $columns;

    public function __construct(string ...$columns)
    {
        $this->columns = array_values($columns);
    }
}
