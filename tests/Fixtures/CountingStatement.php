<?php

declare(strict_types=1);

namespace Tests\Fixtures;

final class CountingStatement extends \PDOStatement
{
    public static int $executions = 0;

    /** @param array<array-key, mixed>|null $params */
    public function execute(?array $params = null): bool
    {
        ++self::$executions;
        return parent::execute($params);
    }
}
