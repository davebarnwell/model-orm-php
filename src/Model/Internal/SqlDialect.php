<?php

declare(strict_types=1);

namespace Freshsauce\Model\Internal;

/** @internal Driver-specific SQL decisions, independent of the connection and model. */
final readonly class SqlDialect
{
    public function __construct(private string $driver)
    {
    }

    public function identifierQuote(): string
    {
        return match ($this->driver) {
            'pgsql', 'sqlsrv', 'dblib', 'mssql', 'sybase' => '"',
            default => '`',
        };
    }

    public function supportsWriteLimit(): bool
    {
        return $this->driver === 'mysql';
    }

    public function returnsInsertedKey(): bool
    {
        return $this->driver === 'pgsql';
    }

    /**
     * Identifiers are already quoted by the model. Values are placeholders or SQL NULL.
     *
     * @param list<string> $columns
     * @param list<string> $values
     */
    public function insert(string $table, array $columns, array $values, string $key): string
    {
        $sql = 'INSERT INTO ' . $table;
        if ($columns === []) {
            $sql .= match ($this->driver) {
                'pgsql', 'sqlite', 'sqlite2' => ' DEFAULT VALUES',
                default => ' () VALUES ()',
            };
        } else {
            $sql .= ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ')';
        }

        return $this->returnsInsertedKey() ? $sql . ' RETURNING ' . $key : $sql;
    }
}
