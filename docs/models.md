# Model configuration and field mapping

## Mental model

Each Active Record instance represents a row.

- One model class maps to one table.
- Table columns are discovered from the database at runtime.
- Known columns are exposed as dynamic object properties.
- `save()` decides between `insert()` and `update()` based on whether the primary key currently has a non-`null` value.
- When the helper methods stop being enough, you can run SQL directly through `execute()`.

See the [README](../README.md) for current capabilities and the [roadmap](../ROADMAP.md) for proposed features.

## Defining a model

The minimum definition is a table name:

```php
class Category extends Freshsauce\Model\Model
{
    protected static $_tableName = 'categories';
}
```

Optional configuration points:

```php
class Category extends Freshsauce\Model\Model
{
    protected static $_tableName = 'categories';
    protected static $_primary_column_name = 'id';
    protected static bool $_strict_fields = false;
    protected static bool $_auto_timestamps = true;
}
```

Available configuration members:

- `protected static $_tableName`: required; the database table to use
- `protected static $_primary_column_name`: defaults to `id`
- `protected static bool $_strict_fields`: defaults to `false`
- `protected static bool $_auto_timestamps`: defaults to `true`
- `protected static ?string $_created_at_column`: defaults to `created_at`
- `protected static ?string $_updated_at_column`: defaults to `updated_at`
- `protected static array $_casts`: optional field cast map
- `public static $_db`: only redeclare this when a subclass needs its own isolated connection

Custom primary keys are supported:

```php
class CodedCategory extends Freshsauce\Model\Model
{
    protected static $_tableName = 'coded_categories';
    protected static $_primary_column_name = 'code';
}
```

PostgreSQL schema-qualified tables are also supported:

```php
class ReportingCategory extends Freshsauce\Model\Model
{
    protected static $_tableName = 'reporting.categories';
}
```

## How field mapping works

The ORM reads the table's columns from the database and uses those columns as the model's real fields.

```php
$category = new Category([
    'name' => 'Fiction',
]);
```

Important behavior:

- `hydrate()` only maps known table columns
- omitted columns without an application default read as `null` and remain clean, so SQL defaults can apply on insert
- supplying a key with `null` marks it dirty and writes SQL `NULL`
- later calls to `hydrate()` preserve omitted values and their dirty flags
- unknown fields are ignored during hydration
- `toArray()` only returns known table columns
- insert and update statements only write known table columns

That last point matters when strict field mode is disabled. Unknown assignments can still exist on the in-memory object, but they will not be persisted unless they match a real table column.

## Application defaults

A library can supply initial values for new records by overriding `defaultsForNewModel()`. The hook returns an empty array by default. This example extends the [quick start model](../README.md#quick-start).

```php
class DraftCategory extends Category
{
    protected static function defaultsForNewModel(): array
    {
        return ['name' => 'Untitled'];
    }
}

$draft = new DraftCategory();
$draft->getDirty(); // ['name' => 'Untitled']
$draft->save();
$draft->getOriginal('name'); // 'Untitled'

$unnamed = new DraftCategory(['name' => null]);
$unnamed->save(); // Writes SQL NULL.
```

For ordinary columns, the first available value wins.

1. A supplied constructor key always wins, including `null`, `false`, `0` and an empty string.
2. A model default goes through the usual assignment casts and is dirty until saved. A default of `null` deliberately writes SQL `NULL`.
3. When both omit a column, the database can provide its default. Reload the row to see that value.

The hook runs once when the constructor receives a missing or null primary key. It never runs on database reads, subsequent `hydrate()` calls, `clear()` or unserialisation. Automatic timestamps still take precedence at write time.

A non-null primary key, including zero, skips defaults even for explicit inserts. Assigning a key later clears implicit defaults so a partial update cannot overwrite existing data. Explicit assignments and fields marked with `markFieldDirty()` survive. For an insert with a manually chosen key, supply the values you want to write.

Use column names as keys. A primary key default throws `ConfigurationException` because it could redirect a save to an existing row. Unknown columns follow the usual hydration rules. A downstream subclass can use `['name' => 'Local title'] + parent::defaultsForNewModel()` to override one inherited value. See [DefaultedCategory](../test-src/Model/DefaultedCategory.php) for typed enum defaults.

## Strict field mode

Strict field mode changes assignment behavior from permissive to fail-fast.

Per model:

```php
class StrictCategory extends Freshsauce\Model\Model
{
    protected static $_tableName = 'categories';
    protected static bool $_strict_fields = true;
}
```

At runtime:

```php
Category::useStrictFields(true);
```

What changes when strict mode is on:

- `__set()` resolves the requested property name against real fields
- unknown fields throw `UnknownFieldException`
- camelCase field names such as `updatedAt` are normalised to real columns such as `updated_at`

What happens when strict mode is off:

- unknown fields can be assigned to the in-memory model
- those fields are not written by `insert()` or `update()`
- this keeps older code working, but it can hide typos
