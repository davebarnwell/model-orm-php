# Choosing public JSON fields

Extend the [quick start model](../README.md#quick-start) to publish a selected set of fields. Implement PHP's `JsonSerializable` interface so `json_encode()` calls the method supplied by `JsonOutput`.

```php
use Freshsauce\Model\JsonFields;
use Freshsauce\Model\JsonOutput;

#[JsonFields('id', 'name')]
final class PublicCategory extends Category implements JsonSerializable
{
    use JsonOutput;
}

$public = new PublicCategory(['id' => 7, 'name' => 'Fiction']);
echo json_encode($public, JSON_THROW_ON_ERROR); // {"id":7,"name":"Fiction"}
```

Declare the list on each concrete class. An unlisted subclass produces `{}`. New columns remain hidden until you add them. Use exact field names. Requesting a missing property raises `UnknownFieldException`. The default formatter reads current values, including unsaved edits, without querying the database.

The list applies only to this JSON representation. [Input permissions](record-helpers.md), persistence, dirty tracking, `toArray()` and PHP `serialize()` remain independent. Encoding `$public->toArray()` can expose private fields.

## Formatting

| Field value | JSON representation |
| --- | --- |
| Backed enum | Integer or string backing value |
| `Cast::Date` | Calendar date such as `2026-01-01` |
| Other date and time objects | UTC timestamp to whole seconds such as `2025-12-31T23:30:00Z` |
| Scalar or null | Original value, including decimal strings |
| Array, `stdClass` or `JsonSerializable` | PHP's normal JSON encoding of the complete value |

The list filters top-level fields. Review the entire contents of nested objects and arrays before exposing them. For a custom value object, implement `JsonSerializable` or override `jsonFieldValue()`. A top-level object without a supported representation raises `ModelException`.

For a model with a `code` column cast to your package's `ProductCode` class, include `code` in the public fields. Inside the model, alias the trait method so other fields retain their default formatting.

```php
use JsonOutput { jsonFieldValue as private formatDefault; }

protected function jsonFieldValue(string $field, mixed $value): mixed
{
    if ($field === 'code' && $value instanceof ProductCode) {
        return $value->label();
    }
    return $this->formatDefault($field, $value);
}
```
