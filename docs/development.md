# Developing Model ORM

The library lives in `src/` under `Freshsauce\`. Start with [Model.php](../src/Model/Model.php). Consumer examples live in `test-src/` under `App\`. PHPUnit 10 tests in `tests/` use the `*Test.php` suffix and extend `PHPUnit\Framework\TestCase`.

Read the [contribution guidelines](../CONTRIBUTING.md) for code style, compatibility and pull requests. CI runs the database matrix on PHP 8.4–8.6. Pushes to `main` also publish a GitHub release with a `vYY.MM.DD.n` tag.

## Local setup

Requirements:

- PHP `8.4+`
- `ext-pdo`
- A PDO driver for the database you want to test against, usually `pdo_mysql` or `pdo_pgsql`
- Composer

Install dependencies:

```bash
composer install
```

Start optional local databases:

```bash
docker-compose up -d
```

Default local ports:

- MySQL/MariaDB on host port `3306`
- PostgreSQL on host port `5432`

## Running checks

Use a disposable database. The MySQL tests recreate `categorytest` and the PostgreSQL tests drop and recreate tables and a test schema. The default connection uses MySQL on `127.0.0.1:3306` with user `root` and an empty password. To run without a server, use SQLite in memory.

```bash
MODEL_ORM_TEST_DSN=sqlite::memory: vendor/bin/phpunit -c phpunit.xml.dist
```

PHPStan runs at `level: max` with `phpstan-strict-rules` across the library, example models and tests. Add type assertions in `tests/PHPStan/ModelTypes.php` for public inference changes.

```bash
vendor/bin/phpstan analyse -c phpstan.neon
```

Run the formatter:

```bash
vendor/bin/php-cs-fixer fix
```

Check formatting without changing files:

```bash
vendor/bin/php-cs-fixer fix --dry-run --diff
```

## Database configuration for tests

Override the test connection with environment variables when needed.

MySQL or MariaDB:

```bash
MODEL_ORM_TEST_DSN='mysql:host=127.0.0.1;port=3306' MODEL_ORM_TEST_USER=root MODEL_ORM_TEST_PASS='' vendor/bin/phpunit -c phpunit.xml.dist
```

PostgreSQL:

```bash
MODEL_ORM_TEST_DSN='pgsql:host=127.0.0.1;port=5432;dbname=categorytest' MODEL_ORM_TEST_USER=postgres MODEL_ORM_TEST_PASS='postgres' vendor/bin/phpunit -c phpunit.xml.dist
```
