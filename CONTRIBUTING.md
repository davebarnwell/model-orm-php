# Contributing to Model ORM

Thanks for contributing to `model-orm-php`. The project aims to stay small, practical, and dependable across supported databases, so focused changes and clear validation matter.

## Principles

- Keep changes focused and easy to review.
- Preserve backward compatibility where practical, or call out breaking behavior clearly.
- Design for other libraries to build on. Keep database behaviour reusable and put domain rules in consuming packages. Exercise new extension points through documented APIs in an example model.
- Update tests and docs when public behavior changes.

## Development

See [repository layout, setup and test commands](docs/development.md). Use short, descriptive commit messages in the imperative or present tense.

## Coding expectations

- Follow the existing project style: 4-space indentation, `StudlyCaps` class names, and `camelCase` methods.
- Keep the library framework-agnostic.
- Add or adjust tests for behavior changes, especially cross-database behavior.
- Prefer small, well-scoped pull requests over mixed changes.

## Pull requests

Before opening a pull request:

- Run PHPUnit for the database setup you changed or relied on.
- Run PHPStan and the formatting check.
- Update documentation when API behavior, setup, or migration guidance changes.
- For each PR that changes public behaviour, update the relevant guide under `docs/` and check the README against the public API, Composer requirements and CI matrix. Include a runnable example for new features. Keep proposed APIs in the roadmap.
- [Check the Agent Skill](docs/agents.md#maintaining-the-skill) when a convention, recommended workflow or guide location changes.

When opening a pull request:

- Describe the problem and the change in user-facing terms.
- Note any database-specific assumptions or compatibility impacts.
- Include the commands you ran to validate the change.

## Contribution terms

By submitting code, documentation, or other contributions to this repository, you represent that:

- You have the right to submit the contribution.
- The contribution is your own original work, or you have sufficient rights to provide it under the project license.
- You grant the project permission to use, modify, distribute, and relicense the contribution under the repository's existing license and future versions of that license as needed for project maintenance.

If these terms do not work for you, do not submit the contribution until the terms are clarified with the maintainers.
