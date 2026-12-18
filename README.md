Model ORM for PHP
=================

[![CI](https://github.com/davebarnwell/model-orm-php/actions/workflows/ci.yml/badge.svg)](https://github.com/davebarnwell/model-orm-php/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/davebarnwell/model-orm-php?display_name=tag)](https://github.com/davebarnwell/model-orm-php/releases)
[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)

Model ORM is a PDO-based Active Record foundation for PHP libraries and applications. Extend `Freshsauce\Model\Model` to map a table to a PHP class. The ORM handles persistence, casts, change tracking and transactions. Your library adds the operations and rules its users need.

The runtime stays lightweight. You need PHP 8.4+, PDO and a supported database driver. There are no third-party runtime packages or framework requirements.

## What you can build on

- Map columns to PHP values with cast maps, PHP attributes, backed enums and custom converters.
- Inspect original values and pending edits, validate writes and configure automatic timestamps.
- Query with finders, ordering and counters, or use parameterised SQL for joins and reports.
- Use the same model API with MySQL/MariaDB, PostgreSQL and SQLite.

Each model maps to one table with a single primary key. Your package or host application manages schema migrations. A typed query builder and batched relationship loading are [planned](ROADMAP.md).

## Install in minutes

```bash
composer require freshsauce/model
```

Requirements:

- PHP `8.4+`
- `ext-pdo`
- `pdo_mysql`, `pdo_pgsql` or `pdo_sqlite`

## Quick start

Create a table. This example uses PostgreSQL syntax:

```sql
CREATE TABLE categories (
  id SERIAL PRIMARY KEY,
  name VARCHAR(120) NULL,
  updated_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL
);
```

If you are using MySQL or MariaDB, use `INT AUTO_INCREMENT PRIMARY KEY` for `id` instead.

Connect and define a model:

```php
require_once 'vendor/autoload.php';

Freshsauce\Model\Model::connectDb(
    'pgsql:host=127.0.0.1;port=5432;dbname=categorytest',
    'postgres',
    'postgres'
);

/**
 * @property int|null $id
 * @property string|null $name
 */
class Category extends Freshsauce\Model\Model
{
    protected static $_tableName = 'categories';
    protected static array $_casts = ['id' => 'integer'];
}
```

Create, read, update, and delete records:

```php
$category = new Category([
    'name' => 'Sci-Fi',
]);

if (!$category->save() || $category->id === null) {
    throw new RuntimeException('Could not create the category.');
}

$loaded = Category::getById($category->id) ?? throw new RuntimeException('Category missing.');
$loaded->name = 'Science Fiction';
$loaded->save();
$loaded->delete();
```

## Building a library on top

A catalogue package can give callers a `rename()` operation using the `Category` model above. The package decides what makes a name valid and when to skip a write. The ORM compares the new value with the loaded row.

```php
final class CatalogueCategory extends Category
{
    public function rename(string $name): void
    {
        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('A category needs a name.');
        }

        $this->name = $name;
        if ($this->isDirty('name') && !$this->save()) {
            throw new RuntimeException('Could not rename the category.');
        }
    }
}
```

Let the host configure the connection. Models share it by default. A package can also [isolate its connection](docs/guide.md#multiple-connections). Use documented model methods, validation hooks and `AttributeCast` implementations to extend behaviour. Classes under `Freshsauce\Model\Internal` are implementation details.

## Documentation

Use the docs based on how much detail you need:

- [docs/guide.md](docs/guide.md) for setup, model definition, CRUD, querying, validation, strict fields, and database notes
- [docs/api-reference.md](docs/api-reference.md) for method-by-method behavior and return types
- [EXAMPLE.md](EXAMPLE.md) for shorter copy-paste examples

## What you get

### Full record lifecycle helpers

The base model gives you the methods most applications reach for first:

- `save()`
- `insert()`
- `update()`
- `delete()`
- `deleteById()`
- `deleteAllWhere()`
- `getById()`
- `first()`
- `last()`
- `count()`
- `transaction()`
- `beginTransaction()`
- `commit()`
- `rollBack()`

Use `getOriginal('name')` to read the last known value, `getDirty()` to inspect pending changes and `isDirty('name')` to check one field. Restoring its original value clears an ordinary edit. See [change tracking](docs/guide.md#object-state-helpers) for manual overrides and SQL defaults.

By default, inserts set `created_at` and `updated_at` when present. Updates set only `updated_at` automatically.

Timestamps are generated in UTC using the `Y-m-d H:i:s` format. SQLite stores those values as text, while MySQL/MariaDB and PostgreSQL accept them in timestamp-style columns.

### Transactions without leaving the model

Use the built-in transaction helper when several writes should succeed or fail together:

```php
Category::transaction(function (): void {
    $first = new Category(['name' => 'Sci-Fi']);
    $second = new Category(['name' => 'Fantasy']);
    if (!$first->save() || !$second->save()) {
        throw new RuntimeException('Could not save both categories.');
    }
});
```

If you need lower-level control, the model also exposes `beginTransaction()`, `commit()`, and `rollBack()` as thin wrappers around the current PDO connection.

### Timestamp columns can be configured per model

The default convention remains `created_at` and `updated_at`, but models can now opt into different column names or disable automatic timestamps entirely:

```php
class AuditLog extends Freshsauce\Model\Model
{
    protected static $_tableName = 'audit_logs';
    protected static ?string $_created_at_column = 'created_on';
    protected static ?string $_updated_at_column = 'modified_on';
}

class LegacyCategory extends Freshsauce\Model\Model
{
    protected static $_tableName = 'legacy_categories';
    protected static bool $_auto_timestamps = false;
}
```

### Attribute casting

Use a cast map, repeatable PHP attributes, or both. Keep the PHPDoc alongside the model so PHPStan and your IDE know the types available before and after a save.

```php
use Freshsauce\Model\Cast;
use Freshsauce\Model\CastColumn;
use Freshsauce\Model\Model;

enum Status: string
{
    case Draft = 'draft';
    case Published = 'published';
}

/**
 * @property int|null $id
 * @property Status|null $status
 * @property numeric-string|null $price
 * @property bool|null $is_active
 * @property DateTimeImmutable|null $published_at
 */
#[CastColumn('status', Status::class)]
#[CastColumn('price', Cast::Decimal)]
class Product extends Model
{
    protected static $_tableName = 'products';

    protected static array $_casts = [
        'id' => Cast::Integer,
        'is_active' => 'boolean',
        'published_at' => Cast::DateTime,
    ];
}

$product = new Product(['price' => '19.90']);
$product->status = Status::Published;
$product->save();
```

Existing string casts remain supported. See the [casting guide](docs/guide.md#attribute-casting) for JSON, dates, backed enums, custom value objects and PHPStan examples.

### Upgrading

- PHP 8.4 is now the minimum. Runtime dependencies remain PHP and PDO.
- Omit a field to use its database default. Supply `null` to write SQL `NULL`. Reload to read defaults generated by the database.
- Datetime writes now preserve the instant in UTC. Check existing data if you previously passed non-UTC values. The ORM does not migrate old rows.
- Boolean parameters now bind as `0` or `1`. Single-field ordering accepts only `ASC` or `DESC`, case-insensitively.

The aliases `double`, `real`, `json_array` and `json_object` are deprecated in documentation only. See the [migration table](docs/guide.md#modernising-existing-models). No new runtime notices are emitted.

### Dynamic finders and counters

Build expressive queries straight from method names:

```php
Category::findByName('Science Fiction');
Category::findOneByName('Science Fiction');
Category::firstByName(['Sci-Fi', 'Fantasy']);
Category::lastByName(['Sci-Fi', 'Fantasy']);
Category::countByName('Science Fiction');
```

Legacy snake_case dynamic methods still work during the transition, but they are deprecated and emit `E_USER_DEPRECATED` notices.

If you still have legacy calls such as `find_by_name()`, treat them as migration work rather than the preferred API.

### Focused query helpers

For common read patterns that do not justify raw SQL:

```php
Category::exists();
Category::existsWhere('name = ?', ['Science Fiction']);

$ordered = Category::fetchAllWhereOrderedBy('name', 'ASC');
$latest = Category::fetchOneWhereOrderedBy('id', 'DESC');

$names = Category::pluck('name', '', [], 'name', 'ASC', 10);
```

### Flexible SQL when convenience methods stop helping

Use targeted where clauses:

```php
$one = Category::fetchOneWhere('id = ? OR name = ?', [1, 'Science Fiction']);

$many = Category::fetchAllWhere('name IN (?, ?)', ['Sci-Fi', 'Fantasy']);
```

Or run raw SQL directly through PDO:

```php
$statement = Freshsauce\Model\Model::execute(
    'SELECT * FROM categories WHERE id > ?',
    [10]
);

$rows = $statement->fetchAll(PDO::FETCH_ASSOC);
```

If you change a table schema at runtime and need the model to see the new columns without reconnecting, call `YourModel::refreshTableMetadata()`.

### Validation hooks

Use instance-aware hooks when writes need application rules:

```php
class Category extends Freshsauce\Model\Model
{
    protected static $_tableName = 'categories';

    protected function validateForSave(): void
    {
        if (trim((string) $this->name) === '') {
            throw new RuntimeException('Name is required');
        }
    }
}
```

Use `validateForInsert()` or `validateForUpdate()` when the rules differ by operation.

The static `validate()` hook is deprecated in PHPDoc. Existing overrides still run. Use `validateForSave()` for new validation.

### Strict field mode

Unknown properties are permissive by default for compatibility. If you want typo-safe writes, enable strict field mode:

```php
class Category extends Freshsauce\Model\Model
{
    protected static $_tableName = 'categories';
    protected static bool $_strict_fields = true;
}
```

You can also opt in at runtime with `Category::useStrictFields(true)`.

### Predictable exceptions

The library now throws model-specific exceptions for common failure modes instead of generic `Exception` objects.

- `Freshsauce\Model\Exception\ConnectionException` for missing database connections
- `Freshsauce\Model\Exception\UnknownFieldException` for invalid model fields and dynamic finder columns
- `Freshsauce\Model\Exception\InvalidDynamicMethodException` for unsupported dynamic static methods
- `Freshsauce\Model\Exception\MissingDataException` for invalid access to uninitialized model data

## Database support

MySQL or MariaDB:

```php
Freshsauce\Model\Model::connectDb(
    'mysql:host=127.0.0.1;port=3306;dbname=categorytest',
    'root',
    ''
);
```

PostgreSQL:

```php
Freshsauce\Model\Model::connectDb(
    'pgsql:host=127.0.0.1;port=5432;dbname=categorytest',
    'postgres',
    'postgres'
);
```

SQLite is supported in the library and covered by the automated test suite.

Schema-qualified table names such as `reporting.categories` are supported for PostgreSQL models.

## Built for real projects

The repository includes:

- PHPUnit coverage for core model behavior
- PHPStan at maximum level with strict rules
- PHP-CS-Fixer formatting checks
- GitHub Actions checks on pull requests and pushes to `main` across PHP 8.4–8.6, MariaDB, PostgreSQL and SQLite
- Automatic `vYY.MM.DD.n` CalVer tags and GitHub releases for pushes to `main`

## Learn more

- Need fuller ORM docs? Start with [docs/guide.md](docs/guide.md) and [docs/api-reference.md](docs/api-reference.md).
- Want to see planned improvements? See [ROADMAP.md](ROADMAP.md).
- Want fuller usage examples? See [EXAMPLE.md](EXAMPLE.md).
- Want to contribute? See [CONTRIBUTING.md](CONTRIBUTING.md).
