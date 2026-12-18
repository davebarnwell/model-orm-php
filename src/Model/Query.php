<?php

declare(strict_types=1);

namespace Freshsauce\Model;

use Freshsauce\Model\Exception\ConfigurationException;
use Freshsauce\Model\Internal\SqlDialect;

/** @template TModel of Model */
final class Query
{
    /** @var list<array{string, string, bool}> Column, comparison and whether to include nulls. */
    private array $filters = [];
    /** @var list<int|float|string|bool> */
    private array $params = [];
    /** @var list<array{string, string}> */
    private array $orders = [];
    private bool $empty = false;
    private ?int $limit = null;
    private int $offset = 0;

    /**
     * @internal Use the model's query() factory.
     * @param class-string<TModel> $model
     * @param \Closure(string): string $resolve
     * @param \Closure(string): string $quote
     * @param \Closure(string, mixed): mixed $convert
     * @param \Closure(string, list<int|float|string|bool>, bool): int $aggregate
     */
    public function __construct(
        private readonly string $model,
        private readonly \Closure $resolve,
        private readonly \Closure $quote,
        private readonly \Closure $convert,
        private readonly \Closure $aggregate
    ) {
    }

    /** @return self<TModel> */
    public function where(string $field, mixed $value, string $operator = '='): self
    {
        $operator = strtoupper($operator);
        if (!in_array($operator, ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE'], true)) {
            throw new ConfigurationException("Unsupported comparison [$operator].");
        }
        $field = ($this->resolve)($field);
        $value = $this->parameter($field, $value);
        $next = clone $this;
        if ($value === null) {
            $comparison = match ($operator) {
                '=' => 'IS NULL',
                '!=', '<>' => 'IS NOT NULL',
                default => throw new ConfigurationException("Cannot compare null using [$operator]."),
            };
        } else {
            $comparison = $operator . ' ?';
            $next->params[] = $value;
        }
        $next->filters[] = [$field, $comparison, false];
        return $next;
    }

    /**
     * @param array<array-key, mixed> $values
     * @return self<TModel>
     */
    public function whereIn(string $field, array $values): self
    {
        $field = ($this->resolve)($field);
        $next = clone $this;
        if ($values === []) {
            $next->empty = true;
            return $next;
        }
        $includeNull = false;
        $count = 0;
        foreach ($values as $value) {
            $parameter = $this->parameter($field, $value);
            if ($parameter === null) {
                $includeNull = true;
            } else {
                $next->params[] = $parameter;
                ++$count;
            }
        }
        $next->filters[] = $count === 0
            ? [$field, 'IS NULL', false]
            : [$field, 'IN (' . str_repeat('?,', $count - 1) . '?)', $includeNull];
        return $next;
    }

    /** @return self<TModel> */
    public function whereNull(string $field): self
    {
        return $this->where($field, null);
    }

    /** @return self<TModel> */
    public function whereNotNull(string $field): self
    {
        return $this->where($field, null, '!=');
    }

    /** @return self<TModel> */
    public function orderBy(string $field, string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction);
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new ConfigurationException("Unsupported order direction [$direction].");
        }
        $next = clone $this;
        $next->orders[] = [($this->resolve)($field), $direction];
        return $next;
    }

    /** @return self<TModel> */
    public function limit(int $limit): self
    {
        if ($limit < 1) {
            throw new ConfigurationException('Limit must be greater than zero.');
        }
        $next = clone $this;
        $next->limit = $limit;
        return $next;
    }

    /** @return self<TModel> */
    public function offset(int $offset): self
    {
        if ($offset < 0) {
            throw new ConfigurationException('Offset cannot be negative.');
        }
        $next = clone $this;
        $next->offset = $offset;
        return $next;
    }

    /** @return list<TModel> */
    public function get(): array
    {
        return iterator_to_array($this->stream(), false);
    }

    /** @return TModel|null */
    public function first(): ?Model
    {
        foreach ($this->limit(1)->stream() as $row) {
            return $row;
        }
        return null;
    }

    public function count(): int
    {
        if ($this->empty) {
            return 0;
        }
        if ($this->limit === null) {
            return max(0, $this->model::countAllWhere($this->conditions(), $this->params) - $this->offset);
        }
        return ($this->aggregate)($this->fragment(false), $this->params, true);
    }

    public function exists(): bool
    {
        if ($this->empty) {
            return false;
        }
        if ($this->offset === 0) {
            return $this->model::existsWhere($this->conditions(), $this->params);
        }
        return ($this->aggregate)($this->limit(1)->fragment(false), $this->params, false) !== 0;
    }

    /** @return \Generator<int, TModel, mixed, void> */
    public function stream(): \Generator
    {
        if (!$this->empty) {
            yield from $this->model::streamWhere($this->fragment(), $this->params);
        }
    }

    private function parameter(string $field, mixed $value): int|float|string|bool|null
    {
        if ($value === null) {
            return null;
        }
        $value = ($this->convert)($field, $value);
        if ($value !== null && !is_scalar($value)) {
            throw new ConfigurationException("Expected a scalar database value for [$field].");
        }
        return $value;
    }

    private function conditions(): string
    {
        $parts = [];
        foreach ($this->filters as [$field, $comparison, $includeNull]) {
            $column = ($this->quote)($field);
            $sql = "$column $comparison";
            $parts[] = $includeNull ? "($sql OR $column IS NULL)" : $sql;
        }
        return implode(' AND ', $parts);
    }

    private function fragment(bool $ordered = true): string
    {
        $fragment = $this->conditions();
        $suffix = '';
        if ($ordered && $this->orders !== []) {
            $order = [];
            foreach ($this->orders as [$field, $direction]) {
                $order[] = ($this->quote)($field) . ' ' . $direction;
            }
            $suffix = ' ORDER BY ' . implode(', ', $order);
        }
        if ($this->limit !== null || $this->offset !== 0) {
            $suffix .= (new SqlDialect($this->model::driverName()))->pagination($this->limit, $this->offset);
        }
        return ($fragment === '' && $suffix !== '' ? '1=1' : $fragment) . $suffix;
    }
}
