<?php

declare(strict_types=1);

use App\Model\IsolatedConnectionCategoryA as ModelA;
use App\Model\IsolatedConnectionCategoryB as ModelB;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\SkippedTestSuiteError;
use Tests\Fixtures\CountingStatement;

class SqliteModelTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            throw new SkippedTestSuiteError('The pdo_sqlite extension is required to run SQLite-specific tests.');
        }

        App\Model\SqliteCategory::connectDb('sqlite::memory:', '', '');
        App\Model\SqliteCategory::execute(
            'CREATE TABLE categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NULL,
                updated_at TEXT NULL,
                created_at TEXT NULL
            )'
        );
        App\Model\SqliteCodeCategory::connectDb('sqlite::memory:', '', '');
        App\Model\SqliteCodeCategory::execute(
            'CREATE TABLE code_categories (
                code INTEGER PRIMARY KEY,
                name TEXT NULL
            )'
        );
        App\Model\SqliteStringCodeCategory::connectDb('sqlite::memory:', '', '');
        App\Model\SqliteStringCodeCategory::execute(
            'CREATE TABLE string_code_categories (
                code TEXT PRIMARY KEY,
                name TEXT NULL
            )'
        );
    }

    protected function setUp(): void
    {
        App\Model\SqliteCategory::execute('DELETE FROM `categories`');
        App\Model\SqliteCodeCategory::execute('DELETE FROM `code_categories`');
        App\Model\SqliteStringCodeCategory::execute('DELETE FROM `string_code_categories`');
        $this->resetSqliteSequenceIfPresent();
    }

    private function resetSqliteSequenceIfPresent(): void
    {
        try {
            App\Model\SqliteCategory::execute('DELETE FROM sqlite_sequence WHERE name = ?', ['categories']);
        } catch (\PDOException $e) {
            if (strpos($e->getMessage(), 'no such table: sqlite_sequence') === false) {
                throw $e;
            }
        }
    }

    public function testSqliteInsertWithDirtyFields(): void
    {
        /** @var App\Model\SqliteCategory $category */
        $category = new App\Model\SqliteCategory([
            'name' => 'SQLite Fiction',
        ]);

        self::assertTrue($category->save());
        self::assertSame('SQLite Fiction', $category->name);
        self::assertSame('1', (string) $category->id);
        self::assertNotEmpty($category->created_at);
        self::assertNotEmpty($category->updated_at);

        /** @var App\Model\SqliteCategory|null $reloaded */
        $reloaded = App\Model\SqliteCategory::getById((int) $category->id);

        self::assertNotNull($reloaded);
        self::assertSame('SQLite Fiction', $reloaded->name);
    }

    public function testPageReadsRunOneStatementAndEmptyListsRunNone(): void
    {
        ModelA::connectDb('sqlite::memory:', '', '', [PDO::ATTR_STATEMENT_CLASS => [CountingStatement::class]]);
        ModelA::execute('CREATE TABLE items (id INTEGER PRIMARY KEY, name TEXT)');
        ModelA::execute("INSERT INTO items (name) VALUES ('A'), ('B'), ('C')");
        $model = new class () extends ModelA {
            use Freshsauce\Model\HasQuery;
        };
        $page = $model::query()->orderBy('id')->limit(1)->offset(1);
        CountingStatement::$executions = 0;
        self::assertSame('B', $page->first()?->name);
        self::assertSame(1, CountingStatement::$executions);
        self::assertSame(['B'], array_column($page->get(), 'name'));
        self::assertSame(2, CountingStatement::$executions);
        self::assertSame(1, $page->count());
        self::assertSame(3, CountingStatement::$executions);
        self::assertFalse($page->offset(3)->exists());
        self::assertSame(4, CountingStatement::$executions);

        $empty = $page->whereIn('id', []);
        self::assertSame([], $empty->get());
        self::assertNull($empty->first());
        self::assertSame(0, $empty->count());
        self::assertFalse($empty->exists());
        self::assertSame(4, CountingStatement::$executions);
    }

    public function testGuardedHelpersAcceptNumericColumnNames(): void
    {
        ModelA::connectDb('sqlite::memory:', '', '');
        ModelA::execute('CREATE TABLE items (id INTEGER PRIMARY KEY, "123" TEXT)');
        $model = new #[Freshsauce\Model\Fillable('123')] class () extends ModelA {
            use Freshsauce\Model\RecordHelpers;
        };
        $row = $model::create(['123' => 'First']);
        self::assertSame('First', $row->refresh()->__get('123'));
        $row->fill(['123' => 'Second'])->saveOrFail();
        self::assertSame('Second', $row->refresh()->__get('123'));
    }

    public function testPreparedStatementsStayBoundToTheirOwnConnection(): void
    {
        ModelA::connectDb('sqlite::memory:', '', '');
        ModelB::connectDb('sqlite::memory:', '', '');

        ModelA::execute(
            'CREATE TABLE items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NULL
            )'
        );
        ModelB::execute(
            'CREATE TABLE items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NULL
            )'
        );

        ModelA::execute('INSERT INTO `items` (`name`) VALUES (?)', ['from-a']);
        ModelB::execute('INSERT INTO `items` (`name`) VALUES (?)', ['from-b']);

        /** @var App\Model\IsolatedConnectionCategoryA|null $fromA */
        $fromA = ModelA::fetchOneWhere('`id` = ?', [1]);
        /** @var App\Model\IsolatedConnectionCategoryB|null $fromB */
        $fromB = ModelB::fetchOneWhere('`id` = ?', [1]);

        self::assertNotNull($fromA);
        self::assertNotNull($fromB);
        self::assertSame('from-a', $fromA->name);
        self::assertSame('from-b', $fromB->name);
    }

    public function testMetadataFollowsConnectionAndTargetedRefresh(): void
    {
        ModelA::connectDb('sqlite::memory:', '', '');
        ModelA::execute('CREATE TABLE items (id INTEGER, first_name TEXT)');
        $first = ModelA::$_db;
        self::assertSame(['id', 'first_name'], array_keys((new ModelA())->toArray()));

        $second = new PDO('sqlite::memory:');
        $second->exec('CREATE TABLE items (id INTEGER, second_name TEXT)');
        ModelA::$_db = $second;
        self::assertSame(['id', 'second_name'], array_keys((new ModelA())->toArray()));

        $second->exec('ALTER TABLE items ADD COLUMN extra TEXT');
        ModelA::$_db = $first;
        ModelA::refreshTableMetadata();
        self::assertSame(['id', 'first_name'], array_keys((new ModelA())->toArray()));
        ModelA::$_db = $second;
        self::assertSame(['id', 'second_name'], array_keys((new ModelA())->toArray()));
        ModelA::refreshTableMetadata();
        self::assertSame(['id', 'second_name', 'extra'], array_keys((new ModelA())->toArray()));
    }

    public function testMetadataIsIsolatedAcrossModelsAndReconnects(): void
    {
        ModelA::connectDb('sqlite::memory:', '', '');
        ModelA::execute('CREATE TABLE items (id INTEGER)');
        ModelB::$_db = ModelA::$_db;
        self::assertSame(['id'], array_keys((new ModelA())->toArray()));
        self::assertSame(['id'], array_keys((new ModelB())->toArray()));
        ModelA::execute('ALTER TABLE items ADD COLUMN name TEXT');
        ModelA::refreshTableMetadata();
        self::assertSame(['id', 'name'], array_keys((new ModelA())->toArray()));
        self::assertSame(['id'], array_keys((new ModelB())->toArray()));

        ModelA::connectDb('sqlite::memory:', '', '');
        ModelA::execute('CREATE TABLE items (id INTEGER, code TEXT)');
        self::assertSame(['id', 'code'], array_keys((new ModelA())->toArray()));
        self::assertSame(['id'], array_keys((new ModelB())->toArray()));
    }

    public function testMetadataFollowsTableChangesOnOneConnection(): void
    {
        ModelA::connectDb('sqlite::memory:', '', '');
        ModelA::execute('CREATE TABLE items (id INTEGER)');
        ModelA::execute('CREATE TABLE archived_items (id INTEGER, archived_at TEXT)');
        $model = new class () extends ModelA {
            /** @return list<string> */
            public static function fieldsFor(string $table): array
            {
                static::$_tableName = $table;
                return static::getFieldnames();
            }

            protected static $_tableName = 'items';
        };

        self::assertSame(['id', 'archived_at'], $model::fieldsFor('archived_items'));
        self::assertSame(['id'], $model::fieldsFor('items'));
    }

    public function testSaveUpdatesWhenCustomIntegerPrimaryKeyIsZero(): void
    {
        App\Model\SqliteCodeCategory::execute(
            'INSERT INTO code_categories (code, name) VALUES (?, ?)',
            [0, 'before']
        );

        $category = new App\Model\SqliteCodeCategory([
            'code' => 0,
            'name' => 'after',
        ]);

        self::assertTrue($category->save());
        self::assertSame(1, App\Model\SqliteCodeCategory::count());
        self::assertSame('after', App\Model\SqliteCodeCategory::fetchOneWhere('code = ?', [0])?->name);
    }

    public function testSaveUpdatesWhenCustomStringPrimaryKeyIsZeroLike(): void
    {
        App\Model\SqliteStringCodeCategory::execute(
            'INSERT INTO string_code_categories (code, name) VALUES (?, ?)',
            ['0', 'before']
        );

        $category = new App\Model\SqliteStringCodeCategory([
            'code' => '0',
            'name' => 'after',
        ]);

        self::assertTrue($category->save());
        self::assertSame(1, App\Model\SqliteStringCodeCategory::count());
        self::assertSame('after', App\Model\SqliteStringCodeCategory::fetchOneWhere('code = ?', ['0'])?->name);
    }
}
