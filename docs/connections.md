# Database connections and schema discovery

## Installation

```bash
composer require freshsauce/model
```

Requirements:

- PHP `8.4+`
- `ext-pdo`
- A PDO driver such as `pdo_mysql`, `pdo_pgsql`, or `pdo_sqlite`

## Connecting to the database

Set the PDO connection once before using your models:

```php
Freshsauce\Model\Model::connectDb(
    'mysql:host=127.0.0.1;port=3306;dbname=categorytest',
    'root',
    ''
);
```

`connectDb()` accepts the same first three arguments as `new PDO(...)`, plus optional driver options:

```php
Freshsauce\Model\Model::connectDb(
    'pgsql:host=127.0.0.1;port=5432;dbname=categorytest',
    'postgres',
    'postgres',
    [
        PDO::ATTR_TIMEOUT => 5,
    ]
);
```

What `connectDb()` does:

- creates the PDO connection
- forces `PDO::ATTR_ERRMODE` to `PDO::ERRMODE_EXCEPTION`
- detects the identifier quote character for the current driver
- clears cached prepared statements for the previous connection
- uses a separate table metadata cache for the new connection

By default, the connection is inherited by all subclasses of `Model`.

## Multiple connections

All subclasses share the inherited connection unless a subclass redeclares `public static $_db`.

Example:

```php
class ReportingCategory extends Freshsauce\Model\Model
{
    public static $_db;
    protected static $_tableName = 'categories';
}
```

That lets one model family use a different database connection without affecting the default shared connection.

## Runtime schema changes

Field names are cached separately for each PDO connection, model class and table name. Switching connections or tables selects the corresponding cache. A new connection starts with an empty cache. If the table schema changes while the process is still running, refresh the metadata cache manually:

```php
Category::refreshTableMetadata();
```

This invalidates only the current model and table on the active connection. After changing a shared table, call this on each affected model. In MySQL or MariaDB, refresh after switching databases with `USE` on the same connection if the table name stays the same.

For PostgreSQL, set `$_tableName` to a schema-qualified name such as `reporting.categories` when working outside `public`. Metadata discovery assumes `public` for unqualified names, even after a refresh. Changing `search_path` alone can therefore send reads and writes to a different table from the one used for column discovery.

## Database-specific notes

MySQL and MariaDB:

- the CI matrix exercises the MySQL driver with MariaDB
- support `LIMIT 1` on `UPDATE` and `DELETE` statements used by `update()` and `deleteById()`

PostgreSQL:

- tested in the main integration suite
- supports schema-qualified table names such as `reporting.categories`
- uses `RETURNING` on inserts to capture generated primary keys

SQLite:

- supported and covered by dedicated tests
- stores automatic timestamps as text by default in the test schema
- uses `DEFAULT VALUES` when inserting rows with no dirty fields
