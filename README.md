Model ORM for PHP
=================

[![CI](https://github.com/davebarnwell/model-orm-php/actions/workflows/ci.yml/badge.svg)](https://github.com/davebarnwell/model-orm-php/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/davebarnwell/model-orm-php?display_name=tag)](https://github.com/davebarnwell/model-orm-php/releases)
[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)

Model ORM is an Active Record foundation for PHP libraries and applications. Your package defines models, validation rules and domain methods. The host application configures the database connection. The ORM discovers columns, converts values between PHP and SQL, tracks changes and handles persistence and transactions.

The runtime needs PHP 8.4+, PDO and a driver for MySQL/MariaDB, PostgreSQL or SQLite. It has no third-party package or framework dependencies.

## What you can build on

- Extend `Freshsauce\Model\Model` directly or [generate a base class](docs/generation.md) from a table. Keep your [package methods](docs/extending.md) in a subclass so regeneration preserves them.
- Map columns to PHP values with `#[CastColumn]`, cast maps, backed enums and custom converters.
- Set [model defaults](docs/models.md#application-defaults), inspect pending edits and original values, validate writes and configure automatic timestamps.
- Build [typed queries](docs/typed-queries.md) with cast-aware filters, ordering and pagination. Stream models, fetch a page or use parameterised SQL for joins and reports.
- Give PHPStan property and finder types with [handwritten PHPDoc](docs/casts.md#attributes-and-phpstan) or generated declarations. Run [`model-generate --check`](docs/generation.md#check-for-drift-in-ci) in CI to catch stale generated models.

Each model maps to one table with a single primary key. Your package or host application manages schema migrations. Batched relationship loading is [planned](ROADMAP.md).

## Quick start

Install with Composer and run this example with `pdo_sqlite`. The database exists only for the life of the connection.

```bash
composer require freshsauce/model
```

```php
require_once 'vendor/autoload.php';

use Freshsauce\Model\Cast;
use Freshsauce\Model\CastColumn;
use Freshsauce\Model\Model;

Model::connectDb('sqlite::memory:', '', '');
Model::execute('CREATE TABLE categories (
    id INTEGER PRIMARY KEY,
    name TEXT,
    created_at TEXT,
    updated_at TEXT
)');

/**
 * @property int|null $id
 * @property string|null $name
 */
#[CastColumn('id', Cast::Integer)]
class Category extends Model
{
    protected static $_tableName = 'categories';
}

$category = new Category(['name' => 'Sci-Fi']);
if (!$category->save() || $category->id === null) {
    throw new RuntimeException('Could not save the category.');
}

$loaded = Category::getById($category->id) ?? throw new RuntimeException('Category missing.');
$loaded->name = 'Science Fiction';
$loaded->getOriginal('name'); // 'Sci-Fi'
$loaded->getDirty();          // ['name' => 'Science Fiction']
```

## Documentation by task

| Task | Guide |
| --- | --- |
| Build a PHP package on this ORM | [Extension points, domain methods and validation](docs/extending.md) |
| Share rules with an application | [Package validation and Laravel field errors](docs/external-validation.md) |
| Give a coding agent the ORM conventions | [Use the bundled Agent Skill](docs/agents.md) |
| Connect to a database | [Drivers, connection sharing and schema caches](docs/connections.md) · [PostgreSQL quick start](docs/quick-start.md) |
| Define a model | [Tables, primary keys and field mapping](docs/models.md) · [Generate a typed base class](docs/generation.md) · [Check for drift in CI](docs/generation.md#check-for-drift-in-ci) |
| Type properties or upgrade | [Casts, attributes, PHPStan and migration notes](docs/casts.md) |
| Read or change rows | [Persistence and change tracking](docs/records.md) · [Guarded input, refresh and exceptions](docs/record-helpers.md) · [Transactions](docs/records.md#transactions) |
| Return a model from an API | [Choose public JSON fields and format values](docs/json.md) |
| Filter, order or stream results | [Typed queries](docs/typed-queries.md) · [Pagination](docs/typed-queries.md#results-and-pagination) · [Finders, streaming, counters and SQL](docs/queries.md) |
| Look up a method | [API reference](docs/api-reference.md) · [Guide index](docs/guide.md) · [Examples](EXAMPLE.md) |
| Develop and test the ORM | [Repository and test setup](docs/development.md) · [Contributing](CONTRIBUTING.md) · [Roadmap](ROADMAP.md) |

For each PR that changes public behaviour, update the relevant guide under `docs/` and check the overview, links, runnable example and [agent guidance](docs/agents.md#maintaining-the-skill). Keep proposals in the roadmap.
