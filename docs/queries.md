# Querying records

The examples use the [quick start model](../README.md#quick-start). Bind values with placeholders and keep SQL fragments under application control.

For reusable filters that convert model values to database parameters, see [typed queries](typed-queries.md).

## Query helpers

For custom reads without dropping to raw SQL, use the `fetch...` helpers.

### `fetchAllWhere()` and `fetchOneWhere()`

```php
$many = Category::fetchAllWhere(
    'name IN (?, ?)',
    ['Fiction', 'Fantasy']
);

$one = Category::fetchOneWhere(
    'id = ? OR name = ?',
    [1, 'Fiction']
);
```

Rules:

- pass only the SQL fragment that belongs to the right of `WHERE`
- use PDO placeholders and a matching params array
- `fetchOneWhere()` returns `null` when nothing matches
- `fetchAllWhere()` returns an array of model instances

### Streaming records

Use `streamWhere()` for exports or other jobs that can process one record at a time. It accepts the same fragment and parameters as `fetchAllWhere()`. Omit both to read the whole table.

```php
foreach (Category::streamWhere('id > ? ORDER BY id', [0]) as $category) {
    echo $category->id, ' ', $category->name, PHP_EOL;
}
```

The query starts on first iteration. Each step yields an instance of the calling model with its casts and original values, so PHPStan infers `Category` here. Run the method again for a second pass. The ORM keeps no list of earlier models. Collecting the results with `iterator_to_array()` or storing them yourself uses memory proportional to the rows you retain.

Each stream owns a separate PDO statement. A nested query with the same SQL leaves the outer stream in place on SQLite, PostgreSQL and buffered MySQL/MariaDB. Avoid a query per row for related data. Use a join or fetch related rows in batches.

PDO may still buffer the database result. For MySQL/MariaDB, the host can set `Pdo\Mysql::ATTR_USE_BUFFERED_QUERY => false` in the [connection options](connections.md#connecting-to-the-database). In this mode, finish or release the stream before issuing another statement on that connection. Use a separate connection for concurrent reads.

The cursor closes when the generator finishes, fails during hydration or is released. A `break` in the example releases the temporary generator. If you kept the generator in a variable, release the last reference with `unset($rows)` in a `finally` block when stopping early. Keep the model on the same connection and table throughout iteration.

### Existence and counting helpers

```php
$hasRows = Category::exists();
$hasFiction = Category::existsWhere('name = ?', ['Fiction']);
$matchingCount = Category::countAllWhere('name = ?', ['Fiction']);
```

### Ordered reads

```php
$alphabetical = Category::fetchAllWhereOrderedBy('name', 'ASC');
$latest = Category::fetchOneWhereOrderedBy('id', 'DESC');
```

Rules:

- `orderByField` must resolve to a real model field
- direction must be `ASC` or `DESC`
- `fetchAllWhereOrderedBy()` accepts an optional limit as the fifth argument

Example with conditions and a limit:

```php
$recent = Category::fetchAllWhereOrderedBy(
    'id',
    'DESC',
    'name <> ?',
    ['Archived'],
    10
);
```

### `pluck()`

```php
$names = Category::pluck('name', '', [], 'name', 'ASC', 10);
```

`pluck()` returns an array of scalar column values instead of model objects.

## Dynamic finder and counter methods

Dynamic static methods are supported for simple single-column matching.

Preferred camelCase forms:

```php
Category::findByName('Fiction');
Category::findOneByName('Fiction');
Category::firstByName(['Fiction', 'Fantasy']);
Category::lastByName(['Fiction', 'Fantasy']);
Category::countByName('Fiction');
```

The finder resolves `UpdatedAt` to the `updated_at` column in both the SQLite and [PostgreSQL](quick-start.md) quick starts. Your own table needs that column for this example.

```php
Category::findOneByUpdatedAt('2026-03-08 12:00:00');
```

Behavior:

- scalar input generates `= ?`
- array input generates `IN (?, ?, ...)`
- empty arrays short-circuit without running SQL
- unknown fields throw `UnknownFieldException`
- unsupported dynamic method names throw `InvalidDynamicMethodException`

Legacy snake_case methods still work for now:

```php
Category::find_by_name('Fiction');
Category::count_by_name('Fiction');
```

Those calls emit `E_USER_DEPRECATED`. New code should use camelCase.

## Raw SQL and PDO access

Use `execute()` when you need full SQL control:

```php
$statement = Freshsauce\Model\Model::execute(
    'SELECT * FROM categories WHERE id > ?',
    [10]
);

$rows = $statement->fetchAll(PDO::FETCH_ASSOC);
```

Notes:

- `execute()` returns a `PDOStatement`
- statements are prepared through PDO and cached by connection plus SQL string
- statement caching stays isolated per connection, including subclasses with separate `$_db` properties

## Utility helpers

There are a few small helpers worth knowing about:

- `createInClausePlaceholders([1, 2, 3])` returns `?,?,?`
- `createInClausePlaceholders([])` returns `NULL`
- `datetimeToMysqldatetime($value)` converts a timestamp or date string to `Y-m-d H:i:s`

`datetimeToMysqldatetime()` treats invalid date strings as Unix epoch `0`, formatting the result in the PHP default timezone.
