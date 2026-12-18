---
name: freshsauce-model
description: Build or review PHP models, casts, finders, persistence and schema generation in projects using freshsauce/model or Freshsauce\Model\Model. Skip unrelated PHP and other ORMs.
---

# Work with freshsauce/model

Use the package version the project has installed. Resolve this skill directory's physical path before following relative links through a symlink. If the skill was copied, locate the package with `composer show freshsauce/model --path` and read its `docs/` files. In the ORM checkout, use the working tree. Check the [public API](../../../docs/api-reference.md) before assuming a method exists. Roadmap examples are proposals.

Read the nearby model and schema or migration first. Open only the guides relevant to the change.

- **Map a table** with the [model guide](../../../docs/models.md). Confirm the single primary key and timestamp columns. Public fields bypass magic accessors and change tracking.
- **Extend a package** using [subclasses and validation hooks](../../../docs/extending.md). Keep domain rules in the consuming package and [translate field errors](../../../docs/external-validation.md) in the host. Let the host configure [connections](../../../docs/connections.md). Treat `Freshsauce\Model\Internal` as private implementation.
- **Type a property** using the [cast guide](../../../docs/casts.md). Pair runtime conversion with PHPDoc for PHPStan. Account for null before insert. Test a write and reload to check both conversion directions.
- **Generate a base class** following the [generation guide](../../../docs/generation.md). Preserve handwritten methods in the subclass. Use `model-generate --check` to diagnose drift against an authorised schema before replacing generated code.
- **Accept input** through [opt-in record helpers](../../../docs/record-helpers.md). Only `create()` and `fill()` enforce `#[Fillable]` on the concrete class. Validate values separately.
- **Read or write a record** following the [record lifecycle](../../../docs/records.md). A non-null key makes `save()` update. Omit a column to allow its default. Explicit null writes SQL NULL. Use `getById()` for a nullable model and `find()` for a list.
- **Publish JSON** with the [JSON guide](../../../docs/json.md). Declare public fields separately from input permissions. Review nested values and avoid exporting all columns with `toArray()`.
- **Build typed filters** using [HasQuery](../../../docs/typed-queries.md). Supply PHP values to typed conditions and put the comparison operator last. Page with a unique tie-breaker. Use the unpaged query for totals because `count()` and `exists()` honour pagination.
- **Filter or iterate** using the [query guide](../../../docs/queries.md). Bind stored values, keep SQL fragments under application control and avoid per-row queries. Check driver buffering and cursor lifetime for large reads.

Use the consuming project's own test and static analysis commands. In the ORM checkout follow the [development guide](../../../docs/development.md) and use a disposable database because the integration suite recreates tables.
