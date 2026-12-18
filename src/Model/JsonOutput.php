<?php

declare(strict_types=1);

namespace Freshsauce\Model;

use Freshsauce\Model\Exception\ModelException;
use Freshsauce\Model\Internal\CastResolver;
use Freshsauce\Model\Internal\FieldLists;

/** @phpstan-require-extends Model */
trait JsonOutput
{
    public function jsonSerialize(): \stdClass
    {
        // Read the selected values directly. Serialisation needs no schema query.
        $output = new \stdClass();
        foreach (FieldLists::forModel(static::class, JsonFields::class) as $field) {
            $output->$field = $this->jsonFieldValue($field, $this->__get($field));
        }
        return $output;
    }

    protected function jsonFieldValue(string $field, mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }
        if ($value instanceof \DateTimeInterface) {
            $cast = CastResolver::nameFor(static::class, $field, static::$_casts);
            if (static::normaliseCastType($cast) === 'date') {
                return $value->format('Y-m-d');
            }
            /** @var \DateTimeZone $utc */
            static $utc = new \DateTimeZone('UTC');
            return \DateTimeImmutable::createFromInterface($value)
                ->setTimezone($utc)
                ->format('Y-m-d\TH:i:s\Z');
        }
        if (is_object($value) && $value::class !== \stdClass::class && !$value instanceof \JsonSerializable) {
            throw new ModelException("Provide a JSON representation for [$field] on " . static::class);
        }
        return $value;
    }
}
