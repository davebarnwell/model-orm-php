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

    /** MySQL and SQLite require an explicit unlimited LIMIT for a bare offset. */
    public function pagination(?int $limit, int $offset): string
    {
        $sql = $limit === null ? '' : ' LIMIT ' . $limit;
        if ($offset === 0) {
            return $sql;
        }
        if ($limit === null) {
            $sql = match ($this->driver) {
                'mysql' => ' LIMIT 18446744073709551615',
                'sqlite', 'sqlite2' => ' LIMIT -1',
                default => '',
            };
        }
        return $sql . ' OFFSET ' . $offset;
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
