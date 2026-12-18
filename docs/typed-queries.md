# Typed queries

Add `Freshsauce\Model\HasQuery` to a model or a subclass of a generated base. The trait introduces one static method, `query()`. Existing [finders and SQL helpers](queries.md) keep their current behaviour.

Run this example after the [SQLite quick start](../README.md#quick-start).

```php
use Freshsauce\Model\HasQuery;

final class SearchableCategory extends Category
{
    use HasQuery;
}

$named = SearchableCategory::query()->whereNotNull('name');
$books = $named->whereIn('name', ['Sci-Fi', 'Biography'])->orderBy('name')->orderBy('id');
foreach ($books->stream() as $book) {
    echo $book->name, PHP_EOL;
}
```

PHPStan infers `Query<SearchableCategory>` and a `SearchableCategory` for each row. Each filter or ordering call returns a new query, leaving `$named` reusable. Field validation can load table metadata. Iterating `stream()` issues the row query with a [dedicated cursor](queries.md#streaming-records).

## Conditions

- `where('id', 10, '>=')` compares a field to a value. The operator comes last and defaults to `=`. Also supported are `!=`, `<>`, `<`, `<=`, `>`, `>=`, `LIKE` and `NOT LIKE`. For text patterns supply your own wildcards, for example `where('name', 'Sci%', 'LIKE')`.
- Conditions combine with `AND`. `whereNull('name')` and `whereNotNull('name')` are equivalent to equality and inequality with null. Other comparisons with null raise `ConfigurationException`.
- `whereIn('name', ['A', null])` matches either value within a single grouped condition. An empty list matches nothing and skips the row query.
- `orderBy('name', 'DESC')` accepts `ASC` or `DESC` and defaults to ascending order. Chain calls to break ties. Fields use the model's normal field lookup, including camelCase aliases. Unknown columns, arbitrary expressions, unsupported operators and invalid directions are rejected.

## Parameters

Pass the same PHP value you would assign to the model, including backed enums, dates and custom value objects. The builder converts it once when adding the condition and binds the stored value when reading rows. For example, a [cast](casts.md) for `status` accepts `where('status', Status::Published)`. Use a list for multiple alternatives with `whereIn()`. A single array passed to `where()` needs an appropriate cast such as `Cast::JsonArray`.

Keep the model on the same connection and table while building and running a query. Column validation checks the schema. Your application decides which fields and operations each caller may use.

## Results and pagination

Use the unpaged query for totals and derive a page when reading rows. Include a unique tie-breaker such as the primary key to make ordering predictable.

```php
$catalogue = SearchableCategory::query()->orderBy('name')->orderBy('id');
$page = $catalogue->limit(20)->offset(0);
$rows = $page->get();       // list<SearchableCategory>
$total = $catalogue->count(); // All matching rows
```

Each result method issues its own query. If you already have `$rows`, use `count($rows)` or `$rows !== []` to avoid another round trip.

| Method | Result on the selected page | Empty page |
| --- | --- | --- |
| `get()` | List of models | `[]` |
| `first()` | First model, requesting at most one row | `null` |
| `stream()` | Generator yielding models one at a time | No rows |
| `count()` | Number of rows after offset and limit | `0` |
| `exists()` | Whether the page contains a row | `false` |

`limit()` takes a positive integer. `offset()` takes a non-negative number of rows to skip and works without a limit. Invalid values raise `ConfigurationException`. Calling either method again replaces that setting on the new query.

Counts and existence checks run without loading models or sorting the rows. Each operation takes one statement once metadata is cached. An empty `whereIn()` skips the read entirely. Separate queries can observe different data during concurrent writes. For large sequential exports, consider [streaming](queries.md#streaming-records) or moving forward by a unique key with `where('id', $lastId, '>')->orderBy('id')->limit(100)`.
