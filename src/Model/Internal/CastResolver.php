<?php

declare(strict_types=1);

namespace Freshsauce\Model\Internal;

use Freshsauce\Model\AttributeCast;
use Freshsauce\Model\Cast;
use Freshsauce\Model\CastColumn;
use Freshsauce\Model\Exception\ConfigurationException;
use Freshsauce\Model\Exception\ModelException;
use Freshsauce\Model\Model;

/** @internal */
final class CastResolver
{
    /** @var array<class-string<Model>, array<string, Cast|string>> */
    private static array $attributeCasts = [];

    /** @var array<class-string, object> */
    private static array $casters = [];

    /** @var array<class-string<\BackedEnum>, bool> */
    private static array $integerEnums = [];

    /**
     * @param class-string<Model> $model
     * @param array<string, Cast|string> $map
     */
    public static function nameFor(string $model, string $field, array $map): ?string
    {
        self::$attributeCasts[$model] ??= self::attributesFor($model);
        $cast = $map[$field] ?? self::$attributeCasts[$model][$field] ?? null;
        return $cast instanceof Cast ? $cast->value : $cast;
    }

    /**
     * @template T
     * @param class-string<AttributeCast<T>> $class
     * @return AttributeCast<T>
     */
    public static function caster(string $class): AttributeCast
    {
        $caster = self::$casters[$class] ?? null;
        if ($caster instanceof $class) {
            return $caster;
        }

        $reflection = new \ReflectionClass($class);
        if (!$reflection->isInstantiable() || ($reflection->getConstructor()?->getNumberOfRequiredParameters() ?? 0) > 0) {
            throw new ConfigurationException("Cast [$class] must be instantiable without arguments.");
        }

        return self::$casters[$class] = new $class();
    }

    /** @param class-string<\BackedEnum> $class */
    public static function enumValue(string $model, string $field, string $class, mixed $value): \BackedEnum
    {
        if ($value instanceof $class) {
            return $value;
        }

        // Some PDO drivers return integer columns as strings even in strict mode.
        self::$integerEnums[$class] ??= (new \ReflectionEnum($class))->getBackingType()?->getName() === 'int';
        if (self::$integerEnums[$class] && is_string($value) && (string) (int) $value === $value) {
            $value = (int) $value;
        }
        try {
            if (is_string($value) || is_int($value)) {
                return $class::from($value);
            }
        } catch (\ValueError | \TypeError $error) {
            throw new ModelException("Invalid $class value for [$field] on $model", 0, $error);
        }

        throw new ModelException("Invalid $class value for [$field] on $model");
    }

    /**
     * @param class-string<Model> $model
     * @return array<string, Cast|string>
     */
    private static function attributesFor(string $model): array
    {
        $casts = [];
        $class = new \ReflectionClass($model);
        do {
            $declared = [];
            foreach ($class->getAttributes(CastColumn::class) as $attribute) {
                $column = $attribute->newInstance();
                if (isset($declared[$column->column])) {
                    throw new ConfigurationException("Duplicate CastColumn for [$column->column] on " . $class->getName());
                }
                $declared[$column->column] = $column->cast;
            }
            $casts += $declared;
            $class = $class->getParentClass();
        } while ($class !== false);

        return $casts;
    }
}
