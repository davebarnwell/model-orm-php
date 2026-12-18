# Share validation rules with a host application

A catalogue package can require a name and forbid slashes. A shop using the package might also reserve names starting with `#` for internal use. Collect the messages for both rules before throwing so the user can fix all the problems in one submission.

## Define rules in the package

Run this after the [SQLite quick start](../README.md#quick-start). The rule and exception belong to the example package. The ORM calls [`validateForSave()`](extending.md#validation-hooks) on both insert and update.

```php
final class CategoryRules
{
    /** @return list<string> */
    public static function nameErrors(?string $name): array
    {
        if ($name === null || trim($name) === '') {
            return ['Enter a category name.'];
        }
        return str_contains($name, '/') ? ['Remove the slash from the name.'] : [];
    }
}

final class InvalidCategory extends DomainException
{
    /** @param array<string, list<string>> $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Invalid category.');
    }
}

class ValidatedCategory extends Category
{
    /** @return list<string> */
    protected function nameErrors(): array
    {
        return CategoryRules::nameErrors($this->name ?? null);
    }

    protected function validateForSave(): void
    {
        parent::validateForSave();
        $errors = $this->nameErrors();
        if ($errors !== []) {
            throw new InvalidCategory(['name' => $errors]);
        }
    }
}
```

## Add an application rule

The host can extend the package model and append its own errors. Use the subclass for both new records and queries.

```php
final class ShopCategory extends ValidatedCategory
{
    /** @return list<string> */
    protected function nameErrors(): array
    {
        $errors = parent::nameErrors();
        if (str_starts_with(ltrim($this->name ?? ''), '#')) {
            $errors[] = 'Names starting with # are reserved.';
        }
        return $errors;
    }
}

$category = new ShopCategory(['name' => '#Books/Fiction']);
```

Here `#Books/Fiction` violates both rules. A CLI caller can catch `InvalidCategory` around `$category->save()` and read `$exception->errors['name']`. A validation exception stops the write and leaves the edited values on the model. Set `$category->name` to `Fiction` and retry to save the record.

## Return Laravel validation errors

In a bootstrapped Laravel application, translate the package exception at the boundary where you save the model. Validate the shape and permissions of incoming data before assignment.

```php
use Illuminate\Validation\ValidationException;

try {
    if (!$category->save()) {
        throw new RuntimeException('Category was not saved.');
    }
} catch (InvalidCategory $exception) {
    throw ValidationException::withMessages($exception->errors)
        ->errorBag('category');
}
```

[`withMessages()`](https://api.laravel.com/docs/13.x/Illuminate/Validation/ValidationException.html#method_withMessages) accepts a list of messages per field. Use `$errors->category->get('name')` in Blade after the redirect, or omit `errorBag()` for the default bag. For a request expecting JSON, [Laravel's exception handler](https://laravel.com/docs/13.x/validation#validation-error-response-format) returns HTTP 422 with the messages under `errors.name`. Database exceptions still reach the application's normal error handler.

This example uses a subclass. The [planned validator interface](../ROADMAP.md#proposed-external-validation) would let a host supply additional rules without defining one.
