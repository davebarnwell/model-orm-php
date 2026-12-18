Model ORM for PHP
=================

[![CI](https://github.com/davebarnwell/model-orm-php/actions/workflows/ci.yml/badge.svg)](https://github.com/davebarnwell/model-orm-php/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/davebarnwell/model-orm-php?display_name=tag)](https://github.com/davebarnwell/model-orm-php/releases)
[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)

Model ORM is a PDO-based Active Record foundation for PHP libraries and applications. Extend `Freshsauce\Model\Model` to map a table to a PHP class. The ORM handles persistence, casts, change tracking and transactions. Your library adds the operations and rules its users need.

The runtime stays lightweight. You need PHP 8.4+, PDO and a supported database driver. There are no third-party runtime packages or framework requirements.

## What you can build on

- Map columns to PHP values with cast maps, PHP attributes, backed enums and custom converters.
- Set [model defaults](docs/models.md#application-defaults), inspect pending edits and original values, validate writes and configure automatic timestamps.
- Query with finders, ordering and counters, or use parameterised SQL for joins and reports.
- Use the same model API with MySQL/MariaDB, PostgreSQL and SQLite.

Each model maps to one table with a single primary key. Your package or host application manages schema migrations. A typed query builder and batched relationship loading are [planned](ROADMAP.md).

## Quick start

Install with Composer and run this example with `pdo_sqlite`. The database exists only for the life of the connection.

```bash
composer require freshsauce/model
```

```php
require_once 'vendor/autoload.php';

use Freshsauce\Model\Cast;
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
class Category extends Model
{
    protected static $_tableName = 'categories';
    protected static array $_casts = ['id' => Cast::Integer];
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
| Connect to a database | [Drivers, connection sharing and schema caches](docs/connections.md) · [PostgreSQL quick start](docs/quick-start.md) |
| Define a model | [Tables, primary keys and field mapping](docs/models.md) · [Generate a typed base class](docs/generation.md) · [Check for drift in CI](docs/generation.md#check-for-drift-in-ci) |
| Type properties or upgrade | [Casts, attributes, PHPStan and migration notes](docs/casts.md) |
| Read or change rows | [Persistence, change tracking, transactions and timestamps](docs/records.md) |
| Filter and order results | [Finders, counters and SQL](docs/queries.md) |
| Look up a method | [API reference](docs/api-reference.md) · [Guide index](docs/guide.md) · [Examples](EXAMPLE.md) |
| Develop and test the ORM | [Repository and test setup](docs/development.md) · [Contributing](CONTRIBUTING.md) · [Roadmap](ROADMAP.md) |

Keep this page focused on current capabilities and a runnable example. As each phase lands, update the relevant topic under `docs/` and check the scope and links here. Keep proposals in the roadmap.
