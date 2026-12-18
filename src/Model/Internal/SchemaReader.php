<?php

declare(strict_types=1);

namespace Freshsauce\Model\Internal;

use Freshsauce\Model\Exception\ConfigurationException;

/** @internal Read declared types only during generation, outside runtime column discovery. */
final class SchemaReader
{
    /** @return list<array{name: string, type: string, primary: bool}> */
    public static function columns(\PDO $db, string $table): array
    {
        $driver = $db->getAttribute(\PDO::ATTR_DRIVER_NAME);
        $params = [$table];
        if ($driver === 'pgsql') {
            $params = str_contains($table, '.') ? explode('.', $table, 2) : ['public', $table];
            $sql = <<<'SQL'
                SELECT a.attname, pg_catalog.format_type(a.atttypid, a.atttypmod),
                       CASE WHEN a.attnum = ANY(k.conkey) THEN 1 ELSE 0 END
                FROM pg_catalog.pg_attribute a
                JOIN pg_catalog.pg_class t ON t.oid = a.attrelid
                JOIN pg_catalog.pg_namespace n ON n.oid = t.relnamespace
                LEFT JOIN pg_catalog.pg_constraint k ON k.conrelid = t.oid AND k.contype = 'p'
                WHERE n.nspname = ? AND t.relname = ? AND a.attnum > 0 AND NOT a.attisdropped
                ORDER BY a.attnum
                SQL;
        } elseif ($driver === 'mysql') {
            $sql = <<<'SQL'
                SELECT c.COLUMN_NAME, c.COLUMN_TYPE, k.COLUMN_NAME IS NOT NULL
                FROM information_schema.COLUMNS c
                LEFT JOIN information_schema.KEY_COLUMN_USAGE k
                  ON k.TABLE_SCHEMA = c.TABLE_SCHEMA AND k.TABLE_NAME = c.TABLE_NAME
                 AND k.COLUMN_NAME = c.COLUMN_NAME AND k.CONSTRAINT_NAME = 'PRIMARY'
                WHERE c.TABLE_SCHEMA = DATABASE() AND c.TABLE_NAME = ?
                ORDER BY c.ORDINAL_POSITION
                SQL;
        } elseif ($driver === 'sqlite') {
            $sql = 'SELECT name, type, pk FROM pragma_table_info(?) ORDER BY cid';
        } else {
            throw new ConfigurationException('Model generation requires MySQL/MariaDB, PostgreSQL or SQLite.');
        }

        $statement = $db->prepare($sql);
        $statement->execute($params);
        $columns = [];
        while (($row = $statement->fetch(\PDO::FETCH_NUM)) !== false) {
            if (!is_string($row[0]) || !is_string($row[1]) || !is_numeric($row[2])) {
                throw new ConfigurationException('Unexpected column metadata for ' . $table);
            }
            $columns[] = ['name' => $row[0], 'type' => strtolower($row[1]), 'primary' => (int) $row[2] > 0];
        }
        if ($columns === []) {
            throw new ConfigurationException("No columns found for [$table]. Check the table name and connection.");
        }
        return $columns;
    }
}
