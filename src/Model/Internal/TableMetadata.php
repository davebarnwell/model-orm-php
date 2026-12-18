<?php

declare(strict_types=1);

namespace Freshsauce\Model\Internal;

use Freshsauce\Model\Exception\ConfigurationException;
use Freshsauce\Model\Model;

/** @internal Column names are scoped to the PDO object that supplied them. */
final class TableMetadata
{
    /** @var \WeakMap<\PDO, self>|null */
    private static ?\WeakMap $connections = null;

    /** @var array<class-string<Model>, array<string, list<string>>> */
    private array $columns = [];

    public static function forConnection(\PDO $db): self
    {
        self::$connections ??= new \WeakMap();
        return self::$connections[$db] ??= new self();
    }

    /**
     * @param class-string<Model> $model
     * @param \Closure(): array<array-key, mixed> $discover
     * @return list<string>
     */
    public function columns(string $model, string $table, \Closure $discover): array
    {
        if (!isset($this->columns[$model][$table])) {
            $fields = [];
            foreach ($discover() as $column) {
                if (!is_string($column)) {
                    throw new ConfigurationException('Expected a column name from PDO.');
                }
                $fields[] = $column;
            }
            $this->columns[$model][$table] = $fields;
        }
        return $this->columns[$model][$table];
    }

    /** @param class-string<Model> $model */
    public function forget(string $model, string $table): void
    {
        unset($this->columns[$model][$table]);
    }
}
