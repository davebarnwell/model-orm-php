<?php

declare(strict_types=1);

namespace Freshsauce\Model;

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
            }
        );
    }
}
