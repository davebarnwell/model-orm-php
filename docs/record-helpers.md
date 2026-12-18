# Guarded input and record helpers

Use `Freshsauce\Model\RecordHelpers` on models that need these methods. Existing models keep their own method names. This example extends the [quick start](../README.md#quick-start) after the SQLite table and `Category` class have been defined.

```php
use Freshsauce\Model\Fillable;
use Freshsauce\Model\RecordHelpers;

#[Fillable('name')]
final class EditableCategory extends Category
{
    use RecordHelpers;
}

$category = EditableCategory::create(['name' => 'Books']);
$id = $category->id ?? throw new RuntimeException('No generated key.');
$category->fill(['name' => 'Fiction'])->saveOrFail();

$copy = EditableCategory::getByIdOrFail($id);
$copy->name = 'Unsaved';
$copy->refresh(); // Discards the edit and restores Fiction.
```

## Accepting input

Declare `#[Fillable]` on each concrete class. Only the listed database column names are accepted by `create()` and `fill()`. A subclass starts with no allowed fields until it declares its own list. This also works when extending a [generated base class](generation.md).

- Validate the values and authorise the operation in your application. The list controls which fields can be supplied together.
- Use exact column names. Unknown fields, aliases, unlisted fields and the primary key raise `MassAssignmentException` before assignment. Even a listed primary key is guarded.
- `create()` performs an insert with the usual [defaults](models.md#application-defaults), casts and validation. Call `refresh()` to read database-generated defaults. For a manually chosen primary key, use the [explicit insert API](records.md#creating-records).
- `fill()` leaves omitted fields alone. An explicit null clears the value. A failed cast restores the previous field values and dirty flags.

The constructor, `hydrate()` and direct assignments remain available for trusted code. They bypass the fillable list.

## Missing rows and failed writes

`getByIdOrFail()` and `refresh()` throw `RecordNotFoundException` for a missing row. A refresh uses the current primary key, including zero. A missing key raises `MissingDataException`. A failed lookup leaves local edits intact.

`saveOrFail()` delegates to `save()`. A false result from that call or from the insert in `create()` raises `ModelException`. This includes a [no-op update](records.md#updating-records) when there are no assignments and no timestamp to write. Validation and PDO exceptions propagate unchanged. The ORM exceptions above are in `Freshsauce\Model\Exception`.
