# Model ORM roadmap

The goal is a reusable database foundation for other PHP libraries. A package should be able to build its own domain API on documented model operations, casts and hooks while its host configures the database. Keep the runtime usable with PHP, PDO and a driver alone. Optional tooling belongs in development dependencies.

For each phase, ask what another library could implement using the public API. Keep shared persistence behaviour in the ORM and leave domain policy and framework integration to consumers. Demonstrate new extension points with a downstream model and check its inferred types. The [README](README.md) describes current capabilities. The phases below include planned work.

| Phase | Scope |
| --- | --- |
| [1](https://linear.app/d4b/issue/D4B-1026) | Preserve SQL defaults, boolean values and UTC instants. Validate ordering. |
| [2](https://linear.app/d4b/issue/D4B-1027) | Run PHPStan at maximum level with strict rules and test consumer inference. |
| [3](https://linear.app/d4b/issue/D4B-1028) | Add typed casts, PHP attributes, backed enums and custom value objects. |
| [4](https://linear.app/d4b/issue/D4B-1029) | Track original values, reversible edits and application defaults. |
| [5](https://linear.app/d4b/issue/D4B-1030) | Generate optional model metadata and check for schema drift. |
| [6](https://linear.app/d4b/issue/D4B-1031) | Separate database dialects, table metadata and conversion logic. |
| [7](https://linear.app/d4b/issue/D4B-1032) | Add streaming, safe record helpers and controlled JSON output. |
| [8](https://linear.app/d4b/issue/D4B-1033) | Add a small typed query API alongside SQL fragments. |
| [9](https://linear.app/d4b/issue/D4B-1034) | Assess whether an optional PHPStan extension improves on generated annotations. |
| [10](https://linear.app/d4b/issue/D4B-1047) | Add explicit relationships and query-count guarantees on top of phase 8. |
| [11](https://linear.app/d4b/issue/D4B-1057) | Compose package and application validators, with an optional Laravel adapter. |

## Architecture

`Model` remains the entry point. `Internal\CastResolver` handles attribute discovery, converter reuse and enum conversion. `Internal\SqlDialect` handles quote selection, insert syntax and write limits. Both can be tested without a live database. `Internal\TableMetadata` isolates cached column names by PDO connection, model and table. See the [refresh guide](docs/connections.md#runtime-schema-changes) for runtime schema changes.

## Proposed relationship queries

The following API is a design for phase 10. It is **not available yet**.

```php
$posts = Post::query()
    ->whereHas('comments', fn ($query) => $query->where('approved', true))
    ->withCount('comments')
    ->with(['author', 'comments.author'])
    ->limit(50)
    ->get();
```

Filter parent records with an existence subquery. Count related records in the root SQL statement. In this example, the approval filter selects posts, while the count and eager load include all comments. Apply limits to the parent rows before fetching related records so a post with many comments cannot consume the page.

- [Declare relations](https://linear.app/d4b/issue/D4B-1048) with explicit local and foreign keys and cardinality. An unloaded relation is distinct from a loaded null or empty collection. Reading an unloaded relation should raise a helpful exception without issuing SQL.
- [Batch eager loads](https://linear.app/d4b/issue/D4B-1049) by collecting distinct non-null keys across a page, querying each requested relation once per key batch and grouping the results in memory. Support explicit collection-level loading for records already fetched.
- [Filter and count](https://linear.app/d4b/issue/D4B-1050) with bound parameters and set-based SQL. Avoid duplicate root rows.
- [Test query budgets](https://linear.app/d4b/issue/D4B-1051) with schema caches warmed. Below driver bind limits, the example requires at most four statements for either one or fifty posts. These fetch posts, post authors, comments and comment authors. An empty root result needs one statement. Traversal and serialisation must issue zero additional queries. Above bind limits, allow one query per distinct key batch per relation.
- [Many-to-many](https://linear.app/d4b/issue/D4B-1052) can follow once basic relations work. Batch through an explicit junction table and test shared targets.

Composite primary keys, automatic cascading writes, implicit lazy loading, migration tooling and a full framework-style query builder remain outside this plan.

## Proposed external validation

[Phase 11](https://linear.app/d4b/issue/D4B-1057) would let a package and its host supply validators for the same model without subclassing it. Today a package can [combine rules using an instance hook](docs/external-validation.md).

- [Compose validators](https://linear.app/d4b/issue/D4B-1058) for a specific model type. Accept injected rules scoped to the operation. Give them the operation, cast values, original values and changed fields. Distinguish a missing value from an explicit null. Collect field paths, stable codes and messages, including multiple failures on one field.
- [Validate each write once](https://linear.app/d4b/issue/D4B-1059) after defaults and existing hooks, before issuing the write. Preserve edits on failure and propagate exceptions from existing hooks. Local rules should require no extra queries.
- [Add an optional Laravel adapter](https://linear.app/d4b/issue/D4B-1060) that accepts application rules through Laravel's validation factory and translates the combined failures into a Laravel validation exception. Keep HTTP responses, translation and named error bags in the host. Test both a form redirect and a JSON 422 response.
