# Building a library on Model ORM

A catalogue package can give callers a `rename()` operation using the [quick start `Category` model](../README.md#quick-start). The package decides what makes a name valid and when to skip a write. The ORM compares the new value with the loaded row.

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

Let the host configure the connection. Models share it by default. A package can also [isolate its connection](connections.md#multiple-connections). Use documented model methods, validation hooks and `AttributeCast` implementations to extend behaviour. Classes under `Freshsauce\Model\Internal` are implementation details.

## Validation hooks

The preferred extension points are instance methods:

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

    protected function validateForInsert(): void
    {
        // insert-only rules
    }

    protected function validateForUpdate(): void
    {
        // update-only rules
    }
}
```

Validation order:

- insert path: `validateForSave()`, then `validateForInsert()`
- update path: `validateForSave()`, then `validateForUpdate()`

The legacy static `validate()` method is still called by default through `validateForSave()`, so older models continue to work.

See [sharing validation rules](external-validation.md) for a package that collects errors from an external rule and lets a host add its own. The example also shows how to return those errors through Laravel.

## Exceptions

The ORM raises library-specific exceptions for common failure modes:

- `ConnectionException`: no database connection is configured
- `ConfigurationException`: unsupported order direction, invalid limit, or other setup errors
- `UnknownFieldException`: invalid model property or unresolved dynamic finder field
- `InvalidDynamicMethodException`: unsupported dynamic static method name
- `MissingDataException`: access to model data before initialisation
- `ModelException`: general ORM-specific failure

PDO exceptions still surface for underlying database errors.
