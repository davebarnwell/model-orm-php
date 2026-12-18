<?php

declare(strict_types=1);

namespace Freshsauce\Model\Internal;

/** @internal Shared execution for cached and single-use statements. */
final class Statement
{
    /** @param array<array-key, mixed> $params */
    public static function execute(\PDOStatement $statement, array $params): void
    {
        // PDO treats false as an empty string in execute(array).
        foreach ($params as $key => $value) {
            if (is_bool($value)) {
                $params[$key] = (int) $value;
            }
        }
        $statement->execute($params);
    }

    /** Read COUNT(*) or SELECT 1, with zero for an empty result. */
    public static function fetchInteger(\PDOStatement $statement): int
    {
        try {
            return (int) $statement->fetchColumn();
        } finally {
            // Reading one value does not drain an unbuffered result.
            $statement->closeCursor();
        }
    }
}
