<?php

declare(strict_types=1);

namespace Freshsauce\Model;

use Freshsauce\Model\Exception\MassAssignmentException;
use Freshsauce\Model\Exception\MissingDataException;
use Freshsauce\Model\Exception\ModelException;
use Freshsauce\Model\Exception\RecordNotFoundException;

/** @phpstan-require-extends Model */
trait RecordHelpers
{
    /** @param array<string, mixed> $data */
    public static function create(array $data = []): static
    {
        self::checkFillable($data);
        $record = new static($data);
        if (!$record->insert()) {
            throw new ModelException('Could not insert ' . static::class);
        }
        return $record;
    }

    /** @param array<string, mixed> $data */
    public function fill(array $data): static
    {
        if ($data === []) {
            return $this;
        }
        self::checkFillable($data);
        // Save only the affected values. Cloning a restored record can retain
        // PHP references, which would change the backup during assignment.
        $before = [];
        foreach ($data as $field => $_) {
            if ($this->__isset($field)) {
                $before[$field] = $this->__get($field);
            }
        }
        $dirty = $this->dirty === null ? null : clone $this->dirty;
        try {
            foreach ($data as $field => $value) {
                $this->assignAttribute($field, $value);
            }
        } catch (\Throwable $error) {
            foreach ($data as $name => $_) {
                if (array_key_exists($name, $before)) {
                    $this->data ??= new \stdClass();
                    $this->data->$name = $before[$name];
                } elseif ($this->data !== null) {
                    unset($this->data->$name);
                }
            }
            $this->dirty = $dirty;
            throw $error;
        }
        return $this;
    }

    /** @param array<string, mixed> $data */
    private static function checkFillable(array $data): void
    {
        if ($data === []) {
            return;
        }
        /** @var array<class-string<Model>, list<string>> $allowed */
        static $allowed = [];
        if (!isset($allowed[static::class])) {
            $attributes = (new \ReflectionClass(static::class))->getAttributes(Fillable::class);
            $allowed[static::class] = isset($attributes[0]) ? $attributes[0]->newInstance()->columns : [];
        }
        $fields = static::getFieldnames();
        foreach ($data as $field => $_) {
            if ($field === static::$_primary_column_name
                || !in_array($field, $allowed[static::class], true)
                || !in_array($field, $fields, true)
            ) {
                throw new MassAssignmentException("Cannot assign [$field] on " . static::class);
            }
        }
    }

    public static function getByIdOrFail(int|string $id): static
    {
        return static::getById($id) ?? throw new RecordNotFoundException('No matching row for ' . static::class);
    }

    public function refresh(): static
    {
        $field = static::$_primary_column_name;
        $key = $this->prepareAttributeForDatabase($field, $this->__get($field));
        if (!is_int($key) && !is_string($key)) {
            throw new MissingDataException('Expected a primary key to refresh the record.');
        }
        $fresh = static::getByIdOrFail($key);
        $this->data = $fresh->data;
        $this->clearDirtyFields();
        return $this;
    }

    public function saveOrFail(): static
    {
        if (!$this->save()) {
            throw new ModelException('Could not save ' . static::class);
        }
        return $this;
    }
}
