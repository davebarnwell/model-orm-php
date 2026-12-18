# Creating and changing records

For explicit control over input fields and exception-based writes, see [opt-in record helpers](record-helpers.md).

The examples use the [quick start model](../README.md#quick-start).

## Creating records

The usual path is `save()`:

```php
$category = new Category([
    'name' => 'Science Fiction',
]);

$category->save();
```

`save()` inserts when the primary key is `null`:

```php
$category->id === null;
```

You can also call `insert()` directly:

```php
$category = new Category([
    'name' => 'Biography',
]);

$category->insert();
```

Notes:

- if the configured created timestamp column exists, `insert()` sets it automatically
- if the configured updated timestamp column exists, `insert()` sets it automatically
- timestamps are generated in UTC using `Y-m-d H:i:s`
- `insert(false)` disables automatic timestamps
- `insert(false, true)` allows you to include an explicit primary key value
- `insert()` can still succeed when there are no dirty fields by inserting a default-values row

The following example uses the [custom primary key model](models.md#defining-a-model) and requires a `coded_categories` table with a `code` primary key and a `name` column.

```php
$category = new CodedCategory([
    'code' => 42,
    'name' => 'Meaning',
]);

$category->insert(false, true);
```

## Loading records

Use the lifecycle helpers for common reads:

```php
$category = Category::getById(1);
$first = Category::first();
$last = Category::last();
$count = Category::count();
```

Return values:

- `getById()` returns one model instance or `null`
- `first()` returns one model instance or `null`
- `last()` returns one model instance or `null`
- `count()` returns an integer

`find($id)` behaves differently from `getById()`:

```php
$rows = Category::find(1);
```

`find()` returns an array of model instances, even when matching by the primary key.

## Updating records

Update a loaded model and call `save()`:

```php
$category = Category::getById(1);

if ($category !== null) {
    $category->name = 'Modern Fiction';
    $category->save();
}
```

You can also call `update()` directly:

```php
$category->name = 'Memoir';
$category->update();
```

Update behavior:

- the configured updated timestamp column is refreshed automatically when it exists
- `update(false)` disables automatic timestamp updates
- only dirty known fields are included in the SQL `SET` clause
- `update(false)` returns `false` for an untouched model. If an assignment matches the original, it checks whether the row exists and skips the SQL update
- a no-op update still returns `true` when the row exists and the database reports zero changed rows

`save()` uses update when the primary key has any non-`null` value, including `0` and `'0'`.

## Deleting records

Delete through an instance:

```php
$category = Category::getById(1);
$category?->delete();
```

Delete by primary key:

```php
Category::deleteById(1);
```

Delete by condition:

```php
Category::deleteAllWhere('name = ?', ['Fiction']);
```

Notes:

- `deleteById()` returns `true` only when exactly one row was deleted
- `deleteById()` returns `false` when no row matches
- `deleteAllWhere()` returns the raw `PDOStatement`
- `deleteAllWhere()` expects only the condition fragment, not the `WHERE` keyword

## Object state helpers

The model tracks both data and dirty fields.

Useful instance helpers:

- `hasData()`: whether the model currently has a data container
- `dataPresent()`: same check, but throws `MissingDataException` when absent
- `markFieldDirty($name)`: manually mark a field dirty
- `isFieldDirty($name)`: check whether a field will be written on save
- `clearDirtyFields()`: accept current values as the baseline without saving
- `clear()`: set all known columns to `null` and clear dirty flags
- `toArray()` exports every known column as an associative array. Use [controlled JSON output](json.md) to publish selected fields.

### Inspecting and reverting edits

```php
$category = Category::getById(1) ?? throw new RuntimeException('Missing category');
$original = $category->name;
$category->name = 'Updated';
$changes = $category->getDirty();
$category->name = $original;
$category->isDirty('name'); // false
```

`getOriginal()` returns known values from the last load, successful write or explicit reset. Use `getOriginal('name')` for one field. A new model has no originals. After an insert, omitted columns remain unknown until reloaded, so assigning `null` can still override a database default.

`isDirty()` checks for any changes. Reverting an edit removes it from `getDirty()` unless you called `markFieldDirty()`. A failed save retains both the originals and the pending edits. `clear()` discards the baseline. Automatic timestamps may still change during a save.

JSON casts track nested edits by value. To edit an array property, copy it to a local variable, modify it and assign it back. Use immutable objects with custom converters and replace the value to edit it. The ORM compares replacements using their stored representation, including scalar and array conversions. For example, a converter that stores lowercase text treats `BOOK` and `book` as equivalent.

For a JSON object cast, `getOriginal()` returns a detached object representing the stored JSON. An object implementing `JsonSerializable` can even emit a list, scalar or JSON null. In that case the snapshot implements `JsonSerializable` so assigning it back preserves the exact JSON shape. Database reads still require a JSON object for this cast. Choose `Cast::JsonArray` for lists or a custom converter for other representations.

Serialisation is supported:

- `serialize()` and `unserialize()` preserve values
- dirty state and original values are preserved across serialisation round-trips

## Transactions

Use `transaction()` when several writes should succeed or fail together:

```php
Category::transaction(function (): void {
    $first = new Category(['name' => 'Sci-Fi']);
    $second = new Category(['name' => 'Fantasy']);
    if (!$first->save() || !$second->save()) {
        throw new RuntimeException('Could not save both categories.');
    }
});
```

What it does:

- starts and commits a transaction when none is active
- rolls back automatically if the callback throws
- reuses an existing outer transaction instead of nesting another one

If you need manual control, the model also exposes `beginTransaction()`, `commit()`, and `rollBack()`.

## Timestamp behavior

Automatic timestamp handling is configurable:

- `created_at` is filled on insert by default when that column exists
- `updated_at` is filled on insert and update by default when that column exists
- timestamps are generated in UTC with `gmdate('Y-m-d H:i:s')`
- models without those columns save normally
- set `protected static bool $_auto_timestamps = false;` to disable the feature for a model
- set `protected static ?string $_created_at_column` or `$_updated_at_column` to use custom column names

Example:

```php
class AuditLog extends Freshsauce\Model\Model
{
    protected static $_tableName = 'audit_logs';
    protected static ?string $_created_at_column = 'created_on';
    protected static ?string $_updated_at_column = 'modified_on';
}
```
