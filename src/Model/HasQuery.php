<?php

declare(strict_types=1);

namespace Freshsauce\Model;

use Freshsauce\Model\Internal\Statement;

/** @phpstan-require-extends Model */
trait HasQuery
{
    /** @return Query<static> */
    public static function query(): Query
    {
        // Use the model's assignment and write hooks without constructing a new
        // record or applying insert defaults. One caster serves the whole query.
        $caster = null;
        return new Query(
            static::class,
            static::resolveFieldName(...),
            static::_quote_identifier_part(...),
            static function (string $field, mixed $value) use (&$caster): mixed {
                $caster ??= (new \ReflectionClass(static::class))->newInstanceWithoutConstructor();
                $assigned = $caster->castAttributeForAssignment($field, $value);
                return $caster->prepareAttributeForDatabase($field, $assigned);
            },
            self::pageAggregate(...)
        );
    }

    /** @param list<int|float|string|bool> $params */
    private static function pageAggregate(string $fragment, array $params, bool $count): int
    {
        // Avoid retaining a prepared statement per distinct page in the SQL cache.
        $sql = 'SELECT 1 FROM ' . static::_quote_identifier(static::$_tableName) . ' WHERE ' . $fragment;
        if ($count) {
            $sql = 'SELECT COUNT(*) FROM (' . $sql . ') AS page_rows';
        }
        $statement = static::requireDb()->prepare($sql);
        Statement::execute($statement, $params);
        return Statement::fetchInteger($statement);
    }
}
