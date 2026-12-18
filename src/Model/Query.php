<?php

declare(strict_types=1);

namespace Freshsauce\Model;

use Freshsauce\Model\Exception\ConfigurationException;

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

    /**
     * @internal Use the model's query() factory.
     * @param class-string<TModel> $model
     * @param \Closure(string): string $resolve
     * @param \Closure(string): string $quote
     * @param \Closure(string, mixed): mixed $convert
     */
    public function __construct(
        private readonly string $model,
        private readonly \Closure $resolve,
        private readonly \Closure $quote,
        private readonly \Closure $convert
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

    private function fragment(): string
    {
        $parts = [];
        foreach ($this->filters as [$field, $comparison, $includeNull]) {
            $column = ($this->quote)($field);
            $sql = "$column $comparison";
            $parts[] = $includeNull ? "($sql OR $column IS NULL)" : $sql;
        }
        $fragment = implode(' AND ', $parts);
        if ($this->orders !== []) {
            $order = [];
            foreach ($this->orders as [$field, $direction]) {
                $order[] = ($this->quote)($field) . ' ' . $direction;
            }
            $fragment = ($fragment === '' ? '1=1' : $fragment) . ' ORDER BY ' . implode(', ', $order);
        }
        return $fragment;
    }
}
