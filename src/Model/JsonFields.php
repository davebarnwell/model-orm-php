<?php

declare(strict_types=1);

namespace Freshsauce\Model;

/** Top-level fields exposed by JsonOutput on this concrete model. */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class JsonFields
{
    /** @var list<string> */
    public array $columns;

    public function __construct(string ...$columns)
    {
        $this->columns = array_values($columns);
    }
}
