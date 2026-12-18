# Generating a typed base class

The optional `model-generate` command inspects one table and prints an abstract PHP class. Keep the generated file separate from the subclass that contains your package's methods and validation. The ORM runs without the generator.

## Generate a model

Use PHP 8.4 or later with the tokenizer extension and the PDO driver for your database. Set `MODEL_ORM_DSN` and, if needed, `MODEL_ORM_USER` and `MODEL_ORM_PASS` in your environment. Use a connection with permission to read the table metadata. SQLite files are opened read-only.

For a table named `coded_categories` with an integer primary key `code` and a text column `name`, run the following from a Composer project mapping `App\` to `src/`. In this repository use `bin/model-generate` directly.

```sh
export MODEL_ORM_DSN='sqlite:/path/to/catalogue.db'
mkdir -p src/Model/Generated
vendor/bin/model-generate coded_categories 'App\Model\Generated\CodedCategoryBase' > src/Model/Generated/CodedCategoryBase.php.tmp &&
    php -l src/Model/Generated/CodedCategoryBase.php.tmp &&
    mv src/Model/Generated/CodedCategoryBase.php.tmp src/Model/Generated/CodedCategoryBase.php
```

The temporary file keeps a failed generation from truncating the previous class. Reserve the destination for generated code. Review changes before committing. For PostgreSQL, specify `schema.table` outside `public`. For MySQL or MariaDB, select the database in the DSN.

## Extend it in your package

Write `src/Model/CatalogueCategory.php` once. Regeneration only replaces the base class in the example above.

```php
namespace App\Model;

use App\Model\Generated\CodedCategoryBase;

final class CatalogueCategory extends CodedCategoryBase
{
    public function label(): string
    {
        return $this->name ?? 'Uncategorised';
    }
}
```

After [configuring the connection](connections.md), `CatalogueCategory::findOneByCode(42)` returns a `CatalogueCategory` or `null`. PHPStan infers `list<CatalogueCategory>` for `CatalogueCategory::findByName(['Books'])`. See the [generated base](../tests/Fixtures/Generated/CodedCategoryBase.php) and [consumer subclass](../tests/Fixtures/CatalogueCategory.php).

For a library with its own tooling, pass a PDO connection to `(new Freshsauce\Model\Generator\ModelGenerator())->generate($pdo, $table, $class)`. It returns the source string and leaves file handling to the caller.

Generated casts use inheritable `#[CastColumn]` attributes. A subclass can override one column with its own attribute or cast map and keep the other inferred casts. If the override changes the PHP type, document the new `@property` type on the subclass too. Dynamic finders still take the stored value.

## Inference and limits

- Properties allow `null` before insert, even for required columns. Database constraints still apply on save.
- Common integers, floating-point values, booleans and text receive explicit casts. MySQL `tinyint(1)` stays an integer. Large `BIGINT` identifiers and dates use strings.
- Unrecognised types, including exact decimals and JSON without a known shape, stay `mixed` without an inferred cast or finder signature. Add domain-specific [casts](casts.md) in the subclass. Review inferred types against your actual data, especially with SQLite's flexible typing.
- Generation requires a single primary key and ordinary ASCII identifiers. It rejects column names that differ only in case, duplicate finder names and conflicts with inherited properties or methods. For example, a text column named `field` would generate `countByField()`, already a protected helper. Diagnostics go to standard error and the command exits nonzero on failure.
