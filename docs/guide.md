# ORM Guide

Choose a topic below or see the [API reference](api-reference.md) for exact signatures.

## [Database connections and schema discovery](connections.md)

- <a name="installation"></a>[Installation](connections.md#installation)
- <a name="connecting-to-the-database"></a>[Connecting to the database](connections.md#connecting-to-the-database)
- <a name="multiple-connections"></a>[Multiple connections](connections.md#multiple-connections)
- <a name="runtime-schema-changes"></a>[Runtime schema changes](connections.md#runtime-schema-changes)
- <a name="database-specific-notes"></a>[Database-specific notes](connections.md#database-specific-notes)

## [Model configuration and field mapping](models.md)

- [Generating typed models from a database](generation.md)
- <a name="mental-model"></a>[Mental model](models.md#mental-model)
- <a name="defining-a-model"></a>[Defining a model](models.md#defining-a-model)
- <a name="how-field-mapping-works"></a>[How field mapping works](models.md#how-field-mapping-works)
- [Application defaults](models.md#application-defaults)
- <a name="strict-field-mode"></a>[Strict field mode](models.md#strict-field-mode)

## [Creating and changing records](records.md)

- [Guarded input, refresh and exceptions](record-helpers.md)
- [Public JSON fields and formatting](json.md)
- <a name="creating-records"></a>[Creating records](records.md#creating-records)
- <a name="loading-records"></a>[Loading records](records.md#loading-records)
- <a name="updating-records"></a>[Updating records](records.md#updating-records)
- <a name="deleting-records"></a>[Deleting records](records.md#deleting-records)
- <a name="object-state-helpers"></a>[Object state helpers](records.md#object-state-helpers)
- <a name="inspecting-and-reverting-edits"></a>[Inspecting and reverting edits](records.md#inspecting-and-reverting-edits)
- <a name="transactions"></a>[Transactions](records.md#transactions)
- <a name="timestamp-behavior"></a>[Timestamp behavior](records.md#timestamp-behavior)

## [Querying records](queries.md)

- [Typed filters and ordering](typed-queries.md) · [Results and pagination](typed-queries.md#results-and-pagination)
- <a name="query-helpers"></a>[Query helpers](queries.md#query-helpers)
- <a name="fetchallwhere-and-fetchonewhere"></a>[`fetchAllWhere()` and `fetchOneWhere()`](queries.md#fetchallwhere-and-fetchonewhere)
- [Streaming records](queries.md#streaming-records)
- <a name="existence-and-counting-helpers"></a>[Existence and counting helpers](queries.md#existence-and-counting-helpers)
- <a name="ordered-reads"></a>[Ordered reads](queries.md#ordered-reads)
- <a name="pluck"></a>[`pluck()`](queries.md#pluck)
- <a name="dynamic-finder-and-counter-methods"></a>[Dynamic finder and counter methods](queries.md#dynamic-finder-and-counter-methods)
- <a name="raw-sql-and-pdo-access"></a>[Raw SQL and PDO access](queries.md#raw-sql-and-pdo-access)
- <a name="utility-helpers"></a>[Utility helpers](queries.md#utility-helpers)

## [Casts, PHPStan and upgrades](casts.md)

- <a name="attribute-casting"></a>[Attribute casting](casts.md#attribute-casting)
- <a name="attributes-and-phpstan"></a>[Attributes and PHPStan](casts.md#attributes-and-phpstan)
- <a name="modernising-existing-models"></a>[Modernising existing models](casts.md#modernising-existing-models)
- <a name="custom-value-objects"></a>[Custom value objects](casts.md#custom-value-objects)

## [Building a library on Model ORM](extending.md)

- <a name="validation-hooks"></a>[Validation hooks](extending.md#validation-hooks)
- [Share validation rules and return Laravel field errors](external-validation.md)
- <a name="exceptions"></a>[Exceptions](extending.md#exceptions)

## Suggested reading order

If you are new to the package:

1. Read the [README](../README.md) for the overview and quick start.
2. Choose the relevant topic above.
3. Keep the [API reference](./api-reference.md) open for exact method behavior.
4. Check [EXAMPLE.md](../EXAMPLE.md) for shorter copy-paste examples.
