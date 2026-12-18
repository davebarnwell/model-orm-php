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
    /** @param array<array-key, mixed> $data */
    public static function create(array $data = []): static
    {
        self::checkFillable($data);
        $record = new static($data);
        if (!$record->insert()) {
            throw new ModelException('Could not insert ' . static::class);
        }
        return $record;
    }

    /** @param array<array-key, mixed> $data */
    public function fill(array $data): static
    {
        if ($data === []) {
            return $this;
        }
        self::checkFillable($data);
        // Save only the affected values. Cloning a restored record can retain
        // PHP references, which would change the backup during assignment.
        $before = self::captureFields($this->data, $data);
        $dirty = self::captureFields($this->dirty, $data);
        try {
            foreach ($data as $field => $value) {
                $this->assignAttribute((string) $field, $value);
            }
        } catch (\Throwable $error) {
            $this->data = self::restoreFields($this->data, $data, $before);
            $this->dirty = self::restoreFields($this->dirty, $data, $dirty);
            throw $error;
        }
        return $this;
    }

    /**
     * @param array<array-key, mixed> $input
     * @return array<array-key, mixed>|null
     */
    private static function captureFields(?\stdClass $state, array $input): ?array
    {
        if ($state === null) {
            return null;
        }
        $values = [];
        foreach ($input as $key => $_) {
            $field = (string) $key;
            if (property_exists($state, $field)) {
                $values[$key] = $state->$field;
            }
        }
        return $values;
    }

    /**
     * @param array<array-key, mixed> $input
     * @param array<array-key, mixed>|null $values
     */
    private static function restoreFields(?\stdClass $state, array $input, ?array $values): ?\stdClass
    {
        if ($values === null) {
            return null;
        }
        $state ??= new \stdClass();
        foreach ($input as $key => $_) {
            $field = (string) $key;
            if (array_key_exists($key, $values)) {
                $state->$field = $values[$key];
            } else {
                unset($state->$field);
            }
        }
        return $state;
    }

    /** @param array<array-key, mixed> $data */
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
        foreach ($data as $key => $_) {
            $field = (string) $key;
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
