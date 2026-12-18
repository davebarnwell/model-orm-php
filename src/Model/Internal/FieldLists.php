<?php

declare(strict_types=1);

namespace Freshsauce\Model\Internal;

use Freshsauce\Model\Fillable;
use Freshsauce\Model\JsonFields;
use Freshsauce\Model\Model;

/** @internal Input and output permissions belong to each concrete class. */
final class FieldLists
{
    /** @var array<class-string<Model>, array<class-string, list<string>>> */
    private static array $columns = [];

    /**
     * @param class-string<Model> $model
     * @param class-string<Fillable|JsonFields> $attribute
     * @return list<string>
     */
    public static function forModel(string $model, string $attribute): array
    {
        if (!isset(self::$columns[$model][$attribute])) {
            $attributes = (new \ReflectionClass($model))->getAttributes($attribute);
            self::$columns[$model][$attribute] = isset($attributes[0]) ? $attributes[0]->newInstance()->columns : [];
        }
        return self::$columns[$model][$attribute];
    }
}
