<?php

declare(strict_types=1);

use Tests\Fixtures\CatalogueCategory;
use Tests\Fixtures\EditableCategory;
use Tests\Fixtures\PublicCategory;
use Freshsauce\Model\Exception\MassAssignmentException;
use Freshsauce\Model\Exception\RecordNotFoundException;
use App\Model\CategoryCode;
use App\Model\CategoryRank;
use App\Model\CategoryStatus;
use App\Model\DefaultedCategory;
use App\Model\TypedCategory;
use Freshsauce\Model\Cast;
use Freshsauce\Model\CastColumn;
use Freshsauce\Model\Exception\ConfigurationException;
use Freshsauce\Model\Exception\ModelException;
use Freshsauce\Model\Exception\InvalidDynamicMethodException;
use Freshsauce\Model\Exception\MissingDataException;
use Freshsauce\Model\Exception\UnknownFieldException;
use Freshsauce\Model\Generator\ModelGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Class modelTest
 */
class CategoryTest extends TestCase
{
    private const TEST_DB_NAME = 'categorytest';
    private const PGSQL_SCHEMA = 'orm_phase3';
    private const SQLITE_SEQUENCE_TABLE = 'sqlite_sequence';
    private static ?string $driverName = null;

    /**
     *
     */
    public static function setUpBeforeClass(): void
    {
        // connect and setup db categorytest with table categories
        $dsn = getenv('MODEL_ORM_TEST_DSN');
        $user = getenv('MODEL_ORM_TEST_USER');
        $pass = getenv('MODEL_ORM_TEST_PASS');
        Freshsauce\Model\Model::connectDb(
            $dsn === false || $dsn === '' ? 'mysql:host=127.0.0.1;port=3306' : $dsn,
            $user === false || $user === '' ? 'root' : $user,
            $pass === false ? '' : $pass
        );

        self::$driverName = Freshsauce\Model\Model::driverName();
        $sql_setup = [];
        if (self::$driverName === 'mysql') {
            $sql_setup = [
                'DROP DATABASE IF EXISTS `' . self::TEST_DB_NAME . '`',
                'CREATE DATABASE `' . self::TEST_DB_NAME . '`',
                'USE `' . self::TEST_DB_NAME . '`',
                'CREATE TABLE `categories` (
                 `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                 `name` VARCHAR(120) DEFAULT NULL,
                 `updated_at` TIMESTAMP NULL DEFAULT NULL,
                 `created_at` TIMESTAMP NULL DEFAULT NULL,
                 PRIMARY KEY (`id`)
               ) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8',
                'CREATE TABLE `coded_categories` (
                 `code` INT(11) UNSIGNED NOT NULL,
                 `name` VARCHAR(120) DEFAULT NULL,
                 PRIMARY KEY (`code`)
               ) ENGINE=InnoDB DEFAULT CHARSET=utf8',
                'CREATE TABLE `metadata_refresh_categories` (
                 `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                 `name` VARCHAR(120) DEFAULT NULL,
                 PRIMARY KEY (`id`)
               ) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8',
                'CREATE TABLE `untimed_categories` (
                 `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                 `name` VARCHAR(120) DEFAULT NULL,
                 PRIMARY KEY (`id`)
               ) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8',
                'CREATE TABLE `custom_timestamp_categories` (
                 `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                 `name` VARCHAR(120) DEFAULT NULL,
                 `modified_on` TIMESTAMP NULL DEFAULT NULL,
                 `created_on` TIMESTAMP NULL DEFAULT NULL,
                 PRIMARY KEY (`id`)
               ) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8',
                'CREATE TABLE `casted_categories` (
                 `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                 `name` VARCHAR(120) DEFAULT NULL,
                 `quantity` INT(11) NULL DEFAULT 7,
                 `status` VARCHAR(20) NULL,
                 `effective_date` DATE NULL,
                 `price` VARCHAR(64) NULL,
                 `code` VARCHAR(64) NULL,
                 `rating` DOUBLE NULL,
                 `is_active` TINYINT(1) NULL,
                 `published_at` DATETIME NULL DEFAULT NULL,
                 `meta_array` TEXT NULL,
                 `meta_object` TEXT NULL,
                 PRIMARY KEY (`id`)
               ) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8',
            ];
        } elseif (self::$driverName === 'pgsql') {
            $sql_setup = [
                'DROP SCHEMA IF EXISTS "' . self::PGSQL_SCHEMA . '" CASCADE',
                'DROP TABLE IF EXISTS "categories"',
                'CREATE TABLE "categories" (
                 "id" SERIAL PRIMARY KEY,
                 "name" VARCHAR(120) NULL,
                 "updated_at" TIMESTAMP NULL,
                 "created_at" TIMESTAMP NULL
               )',
                'DROP TABLE IF EXISTS "coded_categories"',
                'CREATE TABLE "coded_categories" (
                 "code" INTEGER PRIMARY KEY,
                 "name" VARCHAR(120) NULL
               )',
                'DROP TABLE IF EXISTS "metadata_refresh_categories"',
                'CREATE TABLE "metadata_refresh_categories" (
                 "id" SERIAL PRIMARY KEY,
                 "name" VARCHAR(120) NULL
               )',
                'DROP TABLE IF EXISTS "untimed_categories"',
                'CREATE TABLE "untimed_categories" (
                 "id" SERIAL PRIMARY KEY,
                 "name" VARCHAR(120) NULL
               )',
                'DROP TABLE IF EXISTS "custom_timestamp_categories"',
                'CREATE TABLE "custom_timestamp_categories" (
                 "id" SERIAL PRIMARY KEY,
                 "name" VARCHAR(120) NULL,
                 "modified_on" TIMESTAMP NULL,
                 "created_on" TIMESTAMP NULL
               )',
                'DROP TABLE IF EXISTS "casted_categories"',
                'CREATE TABLE "casted_categories" (
                 "id" SERIAL PRIMARY KEY,
                 "name" VARCHAR(120) NULL,
                 "quantity" INTEGER NULL DEFAULT 7,
                 "status" VARCHAR(20) NULL,
                 "effective_date" DATE NULL,
                 "price" VARCHAR(64) NULL,
                 "code" VARCHAR(64) NULL,
                 "rating" DOUBLE PRECISION NULL,
                 "is_active" BOOLEAN NULL,
                 "published_at" TIMESTAMP NULL,
                 "meta_array" TEXT NULL,
                 "meta_object" TEXT NULL
               )',
                'CREATE SCHEMA "' . self::PGSQL_SCHEMA . '"',
                'CREATE TABLE "' . self::PGSQL_SCHEMA . '"."schema_categories" (
                 "id" SERIAL PRIMARY KEY,
                 "name" VARCHAR(120) NULL
               )',
            ];
        } elseif (self::$driverName === 'sqlite') {
            $sql_setup = [
                'DROP TABLE IF EXISTS `categories`',
                'CREATE TABLE `categories` (
                 `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                 `name` VARCHAR(120) NULL,
                 `updated_at` TEXT NULL,
                 `created_at` TEXT NULL
               )',
                'DROP TABLE IF EXISTS `coded_categories`',
                'CREATE TABLE `coded_categories` (
                 `code` INTEGER PRIMARY KEY,
                 `name` VARCHAR(120) NULL
               )',
                'DROP TABLE IF EXISTS `metadata_refresh_categories`',
                'CREATE TABLE `metadata_refresh_categories` (
                 `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                 `name` VARCHAR(120) NULL
               )',
                'DROP TABLE IF EXISTS `untimed_categories`',
                'CREATE TABLE `untimed_categories` (
                 `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                 `name` VARCHAR(120) NULL
               )',
                'DROP TABLE IF EXISTS `custom_timestamp_categories`',
                'CREATE TABLE `custom_timestamp_categories` (
                 `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                 `name` VARCHAR(120) NULL,
                 `modified_on` TEXT NULL,
                 `created_on` TEXT NULL
               )',
                'DROP TABLE IF EXISTS `casted_categories`',
                'CREATE TABLE `casted_categories` (
                 `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                 `name` VARCHAR(120) NULL,
                 `quantity` INTEGER NULL DEFAULT 7,
                 `status` VARCHAR(20) NULL,
                 `effective_date` DATE NULL,
                 `price` VARCHAR(64) NULL,
                 `code` VARCHAR(64) NULL,
                 `rating` REAL NULL,
                 `is_active` INTEGER NULL,
                 `published_at` TEXT NULL,
                 `meta_array` TEXT NULL,
                 `meta_object` TEXT NULL
               )',
            ];
        } else {
            throw new RuntimeException('Unsupported PDO driver for tests: ' . self::$driverName);
        }

        foreach ($sql_setup as $sql) {
            Freshsauce\Model\Model::execute($sql);
        }

    }

    /**
     *
     */
    public static function tearDownAfterClass(): void
    {
        if (self::$driverName === 'mysql') {
            Freshsauce\Model\Model::execute('DROP DATABASE IF EXISTS `' . self::TEST_DB_NAME . '`');
        } elseif (self::$driverName === 'pgsql') {
            Freshsauce\Model\Model::execute('DROP SCHEMA IF EXISTS "' . self::PGSQL_SCHEMA . '" CASCADE');
            Freshsauce\Model\Model::execute('DROP TABLE IF EXISTS "categories"');
            Freshsauce\Model\Model::execute('DROP TABLE IF EXISTS "coded_categories"');
            Freshsauce\Model\Model::execute('DROP TABLE IF EXISTS "metadata_refresh_categories"');
            Freshsauce\Model\Model::execute('DROP TABLE IF EXISTS "untimed_categories"');
            Freshsauce\Model\Model::execute('DROP TABLE IF EXISTS "custom_timestamp_categories"');
            Freshsauce\Model\Model::execute('DROP TABLE IF EXISTS "casted_categories"');
        }
    }

    public function setUp(): void
    {
        App\Model\Category::useStrictFields(false);
        App\Model\ValidatingCategory::$validationLog = [];
        App\Model\LegacyValidatingCategory::$validateCalls = 0;

        if (self::$driverName === 'mysql') {
            Freshsauce\Model\Model::execute('TRUNCATE TABLE `categories`');
            Freshsauce\Model\Model::execute('TRUNCATE TABLE `coded_categories`');
            Freshsauce\Model\Model::execute('TRUNCATE TABLE `metadata_refresh_categories`');
            Freshsauce\Model\Model::execute('TRUNCATE TABLE `untimed_categories`');
            Freshsauce\Model\Model::execute('TRUNCATE TABLE `custom_timestamp_categories`');
            Freshsauce\Model\Model::execute('TRUNCATE TABLE `casted_categories`');
        } elseif (self::$driverName === 'pgsql') {
            Freshsauce\Model\Model::execute('TRUNCATE TABLE "categories" RESTART IDENTITY');
            Freshsauce\Model\Model::execute('TRUNCATE TABLE "coded_categories"');
            Freshsauce\Model\Model::execute('TRUNCATE TABLE "metadata_refresh_categories" RESTART IDENTITY');
            Freshsauce\Model\Model::execute('TRUNCATE TABLE "untimed_categories" RESTART IDENTITY');
            Freshsauce\Model\Model::execute('TRUNCATE TABLE "custom_timestamp_categories" RESTART IDENTITY');
            Freshsauce\Model\Model::execute('TRUNCATE TABLE "casted_categories" RESTART IDENTITY');
            Freshsauce\Model\Model::execute('TRUNCATE TABLE "' . self::PGSQL_SCHEMA . '"."schema_categories" RESTART IDENTITY');
        } elseif (self::$driverName === 'sqlite') {
            Freshsauce\Model\Model::execute('DELETE FROM `categories`');
            Freshsauce\Model\Model::execute('DELETE FROM `coded_categories`');
            Freshsauce\Model\Model::execute('DELETE FROM `metadata_refresh_categories`');
            Freshsauce\Model\Model::execute('DELETE FROM `untimed_categories`');
            Freshsauce\Model\Model::execute('DELETE FROM `custom_timestamp_categories`');
            Freshsauce\Model\Model::execute('DELETE FROM `casted_categories`');
            $this->resetSqliteSequenceIfPresent();
        }
    }

    private function resetSqliteSequenceIfPresent(): void
    {
        try {
            foreach (['categories', 'metadata_refresh_categories', 'untimed_categories', 'custom_timestamp_categories', 'casted_categories'] as $tableName) {
                Freshsauce\Model\Model::execute(
                    'DELETE FROM `' . self::SQLITE_SEQUENCE_TABLE . '` WHERE `name` = ?',
                    [$tableName]
                );
            }
        } catch (\PDOException $e) {
            if (strpos($e->getMessage(), 'no such table: ' . self::SQLITE_SEQUENCE_TABLE) === false) {
                throw $e;
            }
        }
    }

    /** @param array<string, mixed> $data */
    private function createCategory(string $name, array $data = []): App\Model\Category
    {
        $category = new App\Model\Category(array_merge(['name' => $name], $data));
        $category->save();

        return $category;
    }

    public function testCreate(): void
    {
        $_name    = 'Fiction';
        $category = new App\Model\Category(array(
            'name' => $_name
        ));

        $category->save(); // no Id so will insert

        self::assertEquals($category->name, $_name);
        self::assertNotEmpty($category->id);
        self::assertNotEmpty($category->created_at);
        self::assertNotEmpty($category->updated_at);
    }

    public function testCreateAndGetById(): void
    {
        $_name    = 'SciFi';
        $category = $this->createCategory($_name);

        self::assertEquals($category->name, $_name);
        self::assertNotEmpty($category->id);

        // read category back into a new object
        $read_category = App\Model\Category::getById($category->id);
        self::assertNotNull($read_category);
        self::assertEquals($read_category->name, $_name);
        self::assertEquals($read_category->id, $category->id);
        self::assertNotEmpty($category->created_at);
        self::assertNotEmpty($category->updated_at);
    }

    public function testFetchOneWhereReturnsNullWhenMissing(): void
    {
        $missing = App\Model\Category::fetchOneWhere('name = ?', ['__missing__' . uniqid('', true)]);
        self::assertNull($missing);
    }

    public function testCreateAndModify(): void
    {
        $_name    = 'Literature';
        $category = $this->createCategory($_name);

        self::assertEquals($category->name, $_name);
        self::assertNotEmpty($category->id);
        self::assertNotEmpty($category->created_at);
        self::assertNotEmpty($category->updated_at);

        $_id         = $category->id;
        $_updated_at = $category->updated_at;

        $_new_name      = 'Literature - great works';
        $category->name = $_new_name;
        sleep(1); // to ensure updated_at time move forward a second at least
        $category->save();

        self::assertEquals($category->name, $_new_name);
        self::assertEquals($category->id, $_id);
        self::assertNotEquals($category->updated_at, $_updated_at);

    }

    public function testInsertWithDefaultValuesWhenNoDirtyFields(): void
    {
        $category = new App\Model\Category();
        $category->clearDirtyFields();

        self::assertTrue($category->insert(false));
        self::assertNotEmpty($category->id);
    }

    public function testUpdateWithoutDirtyFieldsReturnsFalse(): void
    {
        $category = $this->createCategory('Nonfiction');
        $category->clearDirtyFields();

        self::assertFalse($category->update(false));
    }

    public function testFetchAllWhere(): void
    {
        // Create some categories
        $_names = [
            'Sports',
            'Politics',
            'Biography',
            'Cookbooks'
        ];
        foreach ($_names as $_name) {
            $category = new App\Model\Category(array(
                'name' => $_name
            ));
            $category->save(); // no Id so will insert
        }
        $categories = App\Model\Category::findByName($_names);
        self::assertNotEmpty($categories);
        self::assertContainsOnlyInstancesOf('App\Model\Category', $categories);
        self::assertCount(count($_names), $categories);
    }

    public function testModelStateHelpers(): void
    {
        $category = new App\Model\Category();
        $category->clearDirtyFields();

        self::assertTrue($category->hasData());
        self::assertTrue($category->dataPresent());
        self::assertTrue(isset($category->name));
        self::assertNull($category->name);
        self::assertFalse($category->isFieldDirty('name'));

        $category->name = 'History';
        self::assertTrue($category->isFieldDirty('name'));

        $data = $category->toArray();
        self::assertSame('History', $data['name']);
        self::assertSame(['data', 'dirty'], $category->__sleep());

        $category->clear();
        self::assertNull($category->name);
        self::assertFalse($category->isFieldDirty('name'));
    }

    public function testOriginalValuesFollowSuccessfulWritesAndReverts(): void
    {
        $category = new TypedCategory(['name' => 'First', 'rating' => '4.5']);
        self::assertSame([], $category->getOriginal());
        self::assertSame(['name' => 'First', 'rating' => 4.5], $category->getDirty());
        self::assertTrue($category->save());
        self::assertSame($category->id, $category->getOriginal('id'));
        self::assertFalse($category->isDirty());

        $category->name = 'Second';
        $category->hydrate(['rating' => '4.5']);
        self::assertSame('First', $category->getOriginal('name'));
        self::assertSame(['name' => 'Second'], $category->getDirty());
        $category->name = 'First';
        self::assertFalse($category->isDirty('name'));
        self::assertSame([], $category->getDirty());

        $category->name = 'Third';
        self::assertTrue($category->save());
        self::assertSame('Third', $category->getOriginal('name'));
        self::assertFalse($category->isDirty());

        // The database default was never read back. Explicit null must still be written.
        $category->quantity = null;
        self::assertTrue($category->isDirty('quantity'));
        self::assertTrue($category->save());
        self::assertSame([null], TypedCategory::pluck('quantity'));
    }

    public function testNumericFieldNamesSurviveOriginalAndDirtyLookups(): void
    {
        $category = new TypedCategory();
        $category->__set('123', 'before');
        $category->clearDirtyFields();
        $category->__set('123', 'after');

        self::assertSame('before', $category->getOriginal('123'));
        self::assertSame('before', $category->getOriginal()[123]);
        self::assertSame([123 => 'after'], $category->getDirty());
    }

    public function testOriginalValuesDetachReferencesInRestoredRecords(): void
    {
        $name = 'Before';
        $record = new App\Model\Category();
        $record->__unserialize(['data' => ['name' => &$name]]);
        $record->clearDirtyFields();

        $name = 'After';
        self::assertSame('Before', $record->getOriginal('name'));
        self::assertSame(['name' => 'After'], $record->getDirty());
    }

    public function testNestedJsonChangesDoNotMutateOriginalValues(): void
    {
        $category = new TypedCategory(['meta_object' => (object) ['details' => (object) ['label' => 'old']]]);
        self::assertTrue($category->save());
        $loaded = TypedCategory::first();
        self::assertNotNull($loaded);
        $metadata = $loaded->meta_object;
        self::assertInstanceOf(stdClass::class, $metadata);
        self::assertInstanceOf(stdClass::class, $metadata->details);
        $metadata->details->label = 'new';
        self::assertTrue($loaded->isFieldDirty('meta_object'));
        $original = $loaded->getOriginal('meta_object');
        self::assertInstanceOf(stdClass::class, $original);
        self::assertInstanceOf(stdClass::class, $original->details);
        self::assertSame('old', $original->details->label);
        $original->details->label = 'external';
        $metadata->details->label = 'old';
        self::assertFalse($loaded->isDirty());
        $metadata->details->label = 'saved';
        self::assertTrue($loaded->save());
        self::assertEquals($metadata, TypedCategory::first()?->meta_object);
        self::assertFalse($loaded->isDirty());
    }

    public function testOriginalJsonUsesTheSerialisedRepresentationOfStdClassSubclasses(): void
    {
        $metadata = new class () extends stdClass implements JsonSerializable {
            public string $label = 'draft';

            public function jsonSerialize(): object
            {
                return (object) ['display' => strtoupper($this->label)];
            }
        };
        $category = new TypedCategory(['meta_object' => $metadata]);
        self::assertTrue($category->save());
        self::assertFalse($category->isDirty());
        self::assertEquals((object) ['display' => 'DRAFT'], $category->getOriginal('meta_object'));
        $metadata->label = 'published';
        self::assertTrue($category->isDirty('meta_object'));
        self::assertEquals(TypedCategory::first()?->meta_object, $category->getOriginal('meta_object'));
    }

    public function testRestoringJsonSerialisersPreservesNonObjectPayloads(): void
    {
        foreach ([['red', 'blue'], [], 'red', 0, -0.0, [-0.0], false, null] as $payload) {
            $metadata = new class ($payload) implements JsonSerializable {
                public function __construct(private mixed $payload)
                {
                }

                public function jsonSerialize(): mixed
                {
                    return $this->payload;
                }
            };
            $category = new TypedCategory(['meta_object' => $metadata]);
            self::assertTrue($category->save());
            self::assertFalse($category->isDirty());
            $category->clearDirtyFields();
            self::assertFalse($category->isDirty());
            $original = $category->getOriginal('meta_object');
            self::assertIsObject($original);
            $category->meta_object = (object) ['changed' => true];
            $category->meta_object = $original;
            self::assertFalse($category->isDirty());
            $category->markFieldDirty('meta_object');
            self::assertTrue($category->save());
            self::assertSame([json_encode($payload, JSON_THROW_ON_ERROR)], TypedCategory::pluck('meta_object', 'id = ?', [$category->id]));
        }
    }

    public function testJsonAtTheEncoderLimitCanBeSavedAndReadBack(): void
    {
        // One object and 511 arrays are valid input to PHP's JSON encoder.
        $tree = 'leaf';
        for ($i = 0; $i < 511; ++$i) {
            $tree = [$tree];
        }
        $metadata = new ArrayObject(['tree' => $tree]);
        $category = new TypedCategory(['meta_object' => $metadata]);
        self::assertTrue($category->save());
        self::assertFalse($category->isDirty());
        self::assertSame(
            json_encode($metadata, JSON_THROW_ON_ERROR),
            json_encode(TypedCategory::first()?->meta_object, JSON_THROW_ON_ERROR)
        );
    }

    public function testJsonArrayEditsCompareTheEncodedSignOfZero(): void
    {
        $category = new TypedCategory(['meta_array' => [0.0]]);
        self::assertTrue($category->save());
        $category->meta_array = [-0.0];
        self::assertTrue($category->isDirty('meta_array'));
        self::assertTrue($category->save());
        self::assertSame(['[-0]'], TypedCategory::pluck('meta_array'));
        self::assertFalse($category->isDirty());
        $category->meta_array = [0.0];
        self::assertTrue($category->isDirty('meta_array'));
        $category->meta_array = [-0.0];
        self::assertFalse($category->isDirty());
    }

    public function testRestoringJsonArrayPreservesNestedObjectsAndArrays(): void
    {
        $value = ['details' => (object) [], 'options' => ['colour' => 'red'], 'tags' => []];
        $category = new TypedCategory(['meta_array' => $value]);
        self::assertTrue($category->save());
        $category->meta_array = [];
        $original = $category->getOriginal('meta_array');
        self::assertIsArray($original);
        self::assertInstanceOf(stdClass::class, $original['details']);
        self::assertSame(['colour' => 'red'], $original['options']);
        self::assertSame([], $original['tags']);

        $category->meta_array = $original;
        self::assertFalse($category->isDirty());
        $original['details']->changed = true;
        self::assertTrue($category->isDirty('meta_array'));
        self::assertEquals($value, $category->getOriginal('meta_array'));
    }

    public function testExplicitDirtyOverridesAndOriginalsSurviveSerialisation(): void
    {
        $category = $this->createCategory('Original');
        $category->name = 'Changed';
        $restored = unserialize(serialize($category));
        self::assertInstanceOf(App\Model\Category::class, $restored);
        self::assertSame('Original', $restored->getOriginal('name'));
        $restored->name = 'Original';
        self::assertFalse($restored->isDirty());

        $restored->markFieldDirty('name');
        $restored->name = 'Original';
        self::assertTrue($restored->isDirty('name'));
        self::assertTrue($restored->update(false));
        self::assertFalse($restored->isDirty());
        $restored->clear();
        self::assertSame([], $restored->getOriginal());
        self::assertFalse($restored->isDirty());
    }

    public function testAcceptingAnUndefinedRatingClearsTheEdit(): void
    {
        $category = new TypedCategory(['rating' => NAN]);
        $category->clearDirtyFields();
        self::assertFalse($category->isDirty());
        $category->rating = 0.0;
        self::assertTrue($category->isDirty('rating'));
        $category->rating = NAN;
        self::assertFalse($category->isDirty('rating'));
    }

    public function testEquivalentCastValuesAndExplicitReset(): void
    {
        $category = new TypedCategory([
            'code' => new CategoryCode('BOOK'),
            'published_at' => new DateTimeImmutable('2026-12-18T11:00:00+01:00'),
        ]);
        self::assertTrue($category->save());
        $category->code = new CategoryCode('BOOK');
        $category->published_at = new DateTimeImmutable('2026-12-18T10:00:00Z');
        self::assertFalse($category->isDirty());

        $category->code = new CategoryCode('OTHER');
        self::assertTrue($category->isDirty('code'));
        $category->clearDirtyFields();
        self::assertFalse($category->isDirty());
        self::assertEquals(new CategoryCode('OTHER'), $category->getOriginal('code'));
        self::assertSame(['book'], TypedCategory::pluck('code'));
    }

    public function testCustomScalarAndArrayCastsCompareStoredValues(): void
    {
        $category = new class (['name' => 'BOOK', 'meta_array' => ['red', 'blue']]) extends \Freshsauce\Model\Model {
            protected static $_tableName = 'casted_categories';
            protected static array $_casts = [
                'name' => App\Model\LowercaseCast::class,
                'meta_array' => App\Model\TagListCast::class,
            ];
        };
        self::assertTrue($category->save());
        $category->hydrate(['name' => 'book', 'meta_array' => ['blue', 'red']]);
        self::assertSame([], $category->getDirty());
        self::assertSame('BOOK', $category->getOriginal('name'));
        self::assertSame(['red', 'blue'], $category->getOriginal('meta_array'));

        $category->hydrate(['name' => 'NEW', 'meta_array' => ['green']]);
        self::assertTrue($category->isFieldDirty('name'));
        self::assertTrue($category->isFieldDirty('meta_array'));
        self::assertTrue($category->save());
        self::assertSame(['new'], $category::pluck('name'));
        self::assertSame(['green'], $category::pluck('meta_array'));
    }

    public function testLegacySerialisedDirtyFieldsStillWrite(): void
    {
        $category = $this->createCategory('Original');
        $category->__unserialize([
            'data' => ['id' => $category->id, 'name' => 'Changed'],
            'dirty' => ['name' => true],
        ]);

        $category->markFieldDirty('updated_at'); // Absent from the partial legacy payload.
        self::assertSame(['name' => 'Changed'], $category->getDirty());
        self::assertTrue($category->update(false));
        self::assertArrayNotHasKey('updated_at', $category->getOriginal());
        self::assertSame('Changed', $category->getOriginal('name'));
        self::assertFalse($category->isDirty());
    }

    public function testFailedWritePreservesOriginalAndDirtyValues(): void
    {
        $category = $this->createCategory('Before');
        self::assertTrue($category->delete());
        $category->name = 'After';
        self::assertFalse($category->update(false));
        self::assertSame('Before', $category->getOriginal('name'));
        self::assertSame(['name' => 'After'], $category->getDirty());
    }

    public function testSerializationRoundTripPreservesValuesAndDirtyState(): void
    {
        $category = new App\Model\Category([
            'name' => 'Serialized category',
        ]);
        $category->clearDirtyFields();
        $category->name = 'Serialized category updated';

        $restored = unserialize(serialize($category));

        self::assertInstanceOf(App\Model\Category::class, $restored);
        self::assertSame('Serialized category updated', $restored->name);
        self::assertTrue($restored->isFieldDirty('name'));
    }

    public function testMagicGetThrowsForMissingDataAndUnknownField(): void
    {
        $reflection = new ReflectionClass(App\Model\Category::class);
        /** @var App\Model\Category $categoryWithoutConstructor */
        $categoryWithoutConstructor = $reflection->newInstanceWithoutConstructor();

        self::assertFalse($categoryWithoutConstructor->hasData());

        try {
            $categoryWithoutConstructor->dataPresent();
            self::fail('Expected missing data exception.');
        } catch (MissingDataException $exception) {
            self::assertSame('No data', $exception->getMessage());
        }

        $category = new App\Model\Category();

        $this->expectException(UnknownFieldException::class);
        $this->expectExceptionMessage('Undefined property via __get(): unknown_field');
        $category->__get('unknown_field');
    }

    public function testRecordLifecycleHelpers(): void
    {
        $first = $this->createCategory('Alpha');
        $second = $this->createCategory('Beta');
        $third = $this->createCategory('Gamma');

        self::assertNotNull($first->id);
        self::assertNotNull($second->id);
        self::assertNotNull($third->id);

        self::assertSame(3, App\Model\Category::count());
        self::assertSame($first->id, App\Model\Category::first()?->id);
        self::assertSame($third->id, App\Model\Category::last()?->id);

        $found = App\Model\Category::find($second->id);
        self::assertCount(1, $found);
        self::assertSame($second->id, $found[0]->id);

        $matching = App\Model\Category::fetchAllWhere('name IN (?, ?)', ['Alpha', 'Gamma']);
        self::assertCount(2, $matching);

        self::assertTrue($third->delete());
        self::assertTrue(App\Model\Category::deleteById($second->id));
        self::assertFalse(App\Model\Category::deleteById(999999));

        $statement = App\Model\Category::deleteAllWhere('name = ?', ['Alpha']);
        self::assertSame(1, $statement->rowCount());
        self::assertSame(0, App\Model\Category::count());
    }

    public function testTypedResultsUseTheSamePageForEveryRead(): void
    {
        CatalogueCategory::execute("INSERT INTO coded_categories (code, name) VALUES (1, 'B'), (2, 'A'), (3, 'A'), (4, 'B'), (5, 'C')");
        $base = CatalogueCategory::query()->whereIn('name', ['A', 'B'])->orderBy('name')->orderBy('code', 'DESC');
        $page = $base->offset(1)->limit(2);
        self::assertSame([2, 4], array_column($page->get(), 'code'));
        self::assertSame([2, 4], array_column(iterator_to_array($page->stream()), 'code'));
        self::assertSame(2, $page->first()?->code);
        self::assertSame(2, $page->count());
        self::assertTrue($page->exists());
        self::assertSame(4, $base->count());
        self::assertSame([2, 4, 1], array_column($base->offset(1)->get(), 'code'));
        self::assertSame(1, $page->offset(3)->count());
        self::assertSame(1, $base->limit(1)->count());
        self::assertSame(5, CatalogueCategory::query()->count());
        self::assertTrue(CatalogueCategory::query()->exists());
        foreach ([$base->offset(4), $page->offset(5), $base->whereIn('code', [])] as $empty) {
            self::assertSame([], $empty->get());
            self::assertNull($empty->first());
            self::assertFalse($empty->exists());
            self::assertSame(0, $empty->count());
        }
    }

    public function testQueryResultsAvoidHydratingUnrequestedRows(): void
    {
        EditableCategory::execute("INSERT INTO casted_categories (status, is_active) VALUES ('draft', ?), ('invalid', ?)", [false, false]);
        $query = EditableCategory::query()->where('isActive', false)->orderBy('id');
        self::assertSame(CategoryStatus::Draft, $query->first()?->status);
        self::assertSame(2, $query->count());
        self::assertTrue($query->offset(1)->exists());
        self::assertSame(1, $query->offset(1)->limit(1)->count());
        $this->expectException(ModelException::class);
        $query->get();
    }

    public function testQueryConvertsFiltersUsingWriteCasts(): void
    {
        $name = "O'Reilly' OR 1 = 1 --";
        $record = new EditableCategory([
            'name' => $name,
            'code' => new CategoryCode('BOOK'),
            'status' => CategoryStatus::Published,
            'published_at' => '2026-01-01T01:30:00+02:00',
            'is_active' => false,
        ]);
        self::assertTrue($record->save());
        self::assertTrue((new EditableCategory(['name' => 'Other']))->save());
        $query = EditableCategory::query()
            ->where('name', $name)
            ->whereIn('code', [new CategoryCode('BOOK')])
            ->where('publishedAt', new DateTimeImmutable('2025-12-31T23:30:00Z'))
            ->where('isActive', false)
            ->where('quantity', CategoryRank::Standard)
            ->where('status', CategoryStatus::Published);
        $rows = iterator_to_array($query->stream());
        self::assertCount(1, $rows);
        self::assertSame($name, $rows[0]->name);
        self::assertSame(CategoryStatus::Published, $rows[0]->status);
        self::assertSame(1, iterator_count(EditableCategory::query()->where('name', $name)->stream()));
    }

    public function testQueryGroupsNullableListsAndPreservesReusableOrdering(): void
    {
        CatalogueCategory::execute("INSERT INTO coded_categories (code, name) VALUES (1, NULL), (2, 'A'), (3, 'B'), (4, NULL)");
        $base = CatalogueCategory::query()->where('code', 1, '>')->orderBy('code', 'desc');
        $subset = $base->whereIn('name', [null, 'A']);
        self::assertSame([4, 2], array_column(iterator_to_array($subset->stream()), 'code'));
        self::assertSame([4, 3, 2], array_column(iterator_to_array($base->stream()), 'code'));
        self::assertSame([4], array_column(iterator_to_array($base->whereIn('name', [null])->stream()), 'code'));
        self::assertSame(1, iterator_count($base->whereNull('name')->stream()));
        self::assertSame(2, iterator_count($base->whereNotNull('name')->stream()));
        self::assertSame([], iterator_to_array($base->whereIn('name', [])->stream()));
    }

    public function testQueryOrdersTiesWithoutReplacingThePrimaryOrdering(): void
    {
        CatalogueCategory::execute("INSERT INTO coded_categories (code, name) VALUES (1, 'B'), (2, 'A'), (3, 'A'), (4, 'B')");
        $rows = CatalogueCategory::query()->orderBy('name', 'ASC')->orderBy('code', 'DESC')->stream();
        self::assertSame([3, 2, 4, 1], array_column(iterator_to_array($rows), 'code'));
    }

    public function testQueryRejectsUnsafeConditionsBeforeReadingRows(): void
    {
        $query = CatalogueCategory::query();
        foreach ([
            static fn () => $query->where('code', 1, '= ? OR 1 ='),
            static fn () => $query->where('name', null, '>'),
            static fn () => $query->orderBy('name', 'ASC, code'),
            static fn () => $query->whereIn('missing', []),
            static fn () => $query->orderBy('name DESC'),
            static fn () => $query->limit(0),
            static fn () => $query->limit(-1),
            static fn () => $query->offset(-1),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Invalid query was accepted');
            } catch (ConfigurationException | UnknownFieldException $error) {
                self::assertNotSame('', $error->getMessage());
            }
        }
    }

    public function testStreamKeepsItsPlaceAcrossNestedReadsOfTheSameQuery(): void
    {
        $query = 'code > :minimum ORDER BY code';
        $rows = CatalogueCategory::streamWhere($query, ['minimum' => 1]);
        CatalogueCategory::execute("INSERT INTO coded_categories (code, name) VALUES (1, 'A'), (2, 'B'), (3, 'C')");

        $labels = [];
        foreach ($rows as $index => $row) {
            $labels[] = $row->label();
            if ($index === 0) {
                self::assertSame(2, $row->code);
                self::assertSame(2, $row->getOriginal('code'));
                self::assertFalse($row->isDirty());
                $nested = CatalogueCategory::streamWhere($query, ['minimum' => 2]);
                self::assertSame(['C'], array_column(iterator_to_array($nested), 'name'));
                self::assertSame([], CatalogueCategory::fetchAllWhere($query, ['minimum' => 3]));
            }
        }
        self::assertSame(['B', 'C'], $labels);
    }

    public function testStreamOnlyCastsRowsAsTheyAreRequested(): void
    {
        TypedCategory::execute("INSERT INTO casted_categories (status, is_active) VALUES ('draft', ?), ('invalid', ?)", [false, false]);
        $rows = TypedCategory::streamWhere('is_active = ? ORDER BY id', [false]);
        self::assertSame(CategoryStatus::Draft, $rows->current()->status);

        $this->expectException(ModelException::class);
        $this->expectExceptionMessage('[status]');
        $rows->next();
    }

    public function testUnbufferedStreamReleasesTheConnectionBetweenReads(): void
    {
        if (self::$driverName !== 'mysql') {
            self::markTestSkipped('Requires unbuffered PDO MySQL queries.');
        }
        $db = CatalogueCategory::$_db;
        self::assertNotNull($db);
        CatalogueCategory::execute("INSERT INTO coded_categories (code, name) VALUES (1, 'A'), (2, 'B')");
        CatalogueCategory::refreshTableMetadata();
        $buffered = $db->getAttribute(Pdo\Mysql::ATTR_USE_BUFFERED_QUERY);
        $db->setAttribute(Pdo\Mysql::ATTR_USE_BUFFERED_QUERY, false);
        try {
            foreach (CatalogueCategory::streamWhere() as $row) {
                self::assertNotNull($row->code);
                break;
            }
            self::assertSame(2, CatalogueCategory::count());
            self::assertTrue(CatalogueCategory::existsWhere('code = ?', [2]));
            self::assertSame('A', CatalogueCategory::first()?->label());
            self::assertSame(2, iterator_count(CatalogueCategory::streamWhere()));
        } finally {
            $db->setAttribute(Pdo\Mysql::ATTR_USE_BUFFERED_QUERY, $buffered);
        }
    }

    public function testPublicJsonKeepsDatesEnumsAndNestedObjectsInTheirApiShape(): void
    {
        $category = new PublicCategory([
            'status' => CategoryStatus::Published,
            'quantity' => CategoryRank::Standard,
            'published_at' => '2026-01-01T01:30:00+02:00',
            'effective_date' => '2026-01-01T01:30:00+02:00',
            'meta_object' => (object) ['empty' => new stdClass()],
            'meta_array' => [0, false],
            'code' => new CategoryCode('PRIVATE'),
        ]);
        $expected = '{"name":null,"quantity":0,"status":"published","published_at":"2025-12-31T23:30:00Z",'
            . '"effective_date":"2026-01-01","meta_object":{"empty":{}},"meta_array":[0,false]}';
        self::assertJsonStringEqualsJsonString($expected, json_encode($category, JSON_THROW_ON_ERROR));
        self::assertTrue($category->save());
        self::assertNotNull($category->id);
        $loaded = PublicCategory::getById($category->id);
        self::assertNotNull($loaded);
        self::assertJsonStringEqualsJsonString($expected, json_encode($loaded, JSON_THROW_ON_ERROR));
        self::assertSame('PRIVATE', $loaded->code?->value);
        self::assertFalse($loaded->isDirty());
    }

    public function testJsonExclusionsDoNotAffectPersistenceOrPhpSerialisation(): void
    {
        $category = new PublicCategory(['name' => 'Books', 'price' => '12.50']);
        self::assertTrue($category->save());
        $category->price = '17.00';
        self::assertStringNotContainsString('price', json_encode($category, JSON_THROW_ON_ERROR));
        $restored = unserialize(serialize($category));
        self::assertInstanceOf(PublicCategory::class, $restored);
        self::assertSame('17.00', $restored->toArray()['price']);
        self::assertSame('12.50', $restored->getOriginal('price'));
        self::assertTrue($restored->isDirty('price'));
        self::assertTrue($restored->save());
        self::assertSame(['17.00'], PublicCategory::pluck('price'));
    }

    public function testUnlistedSubclassExportsAnEmptyObject(): void
    {
        $category = new class (['name' => 'Private']) extends PublicCategory {
        };
        self::assertSame('{}', json_encode($category, JSON_THROW_ON_ERROR));
    }

    public function testJsonOutputIsIndependentOfInputPermissionsAndTheConnection(): void
    {
        $category = new #[Freshsauce\Model\Fillable('price')] #[Freshsauce\Model\JsonFields('name')]
        class (['name' => 'Books']) extends PublicCategory {
            use Freshsauce\Model\RecordHelpers;
        };
        $category->fill(['price' => '19.00']);
        $connection = PublicCategory::$_db;
        try {
            PublicCategory::$_db = null;
            self::assertSame('{"name":"Books"}', json_encode($category, JSON_THROW_ON_ERROR));
        } finally {
            PublicCategory::$_db = $connection;
        }
        $this->expectException(MassAssignmentException::class);
        $category->fill(['name' => 'Changed']);
    }

    public function testCustomValueObjectsRequireAnExplicitJsonRepresentation(): void
    {
        $category = new #[Freshsauce\Model\JsonFields('code')] class (['code' => new CategoryCode('PRIVATE')]) extends PublicCategory {
        };
        $this->expectException(ModelException::class);
        $this->expectExceptionMessage('[code]');
        json_encode($category, JSON_THROW_ON_ERROR);
    }

    public function testRecordHelpersApplyDefaultsCastsAndRefreshTheSameInstance(): void
    {
        $record = EditableCategory::create(['name' => 'Books']);
        self::assertNotNull($record->id);
        self::assertSame(CategoryStatus::Draft, $record->status);
        self::assertTrue($record->is_active);
        $record->fill(['status' => 'published'])->saveOrFail();
        $loaded = EditableCategory::getByIdOrFail($record->id);
        self::assertSame(CategoryStatus::Published, $loaded->status);
        $loaded->fill(['name' => null])->saveOrFail();
        $record->name = 'Local change';
        self::assertSame($record, $record->refresh());
        self::assertNull($record->name);
        self::assertFalse($record->isDirty());
        self::assertSame(CategoryStatus::Published, $record->getOriginal('status'));
    }

    public function testFillRejectsTheEntireInputWhenOneFieldIsGuarded(): void
    {
        $record = EditableCategory::create(['name' => 'Original']);
        foreach (['is_active', 'isActive', 'unknown', 'id'] as $field) {
            try {
                $record->fill(['name' => 'Changed', $field => false]);
                self::fail("Accepted guarded field $field");
            } catch (MassAssignmentException) {
                self::assertSame('Original', $record->name);
                self::assertFalse($record->isDirty());
            }
        }
    }

    public function testCreateCannotOverwriteAnExistingRowWithASuppliedKey(): void
    {
        $record = EditableCategory::create(['name' => 'Original']);
        self::assertNotNull($record->id);
        try {
            EditableCategory::create(['name' => 'Changed', 'id' => $record->id]);
            self::fail('Accepted a primary key');
        } catch (MassAssignmentException) {
            self::assertSame('Original', EditableCategory::getByIdOrFail($record->id)->name);
            self::assertSame(1, EditableCategory::count());
        }
    }

    public function testRefreshUsesCustomKeysAndLeavesEditsIntactOnMissingRows(): void
    {
        CatalogueCategory::execute("INSERT INTO coded_categories (code, name) VALUES (0, 'First')");
        $row = CatalogueCategory::getByIdOrFail(0);
        CatalogueCategory::execute("UPDATE coded_categories SET name = 'Second' WHERE code = 0");
        self::assertSame('Second', $row->refresh()->label());
        $row->name = 'Local';
        self::assertTrue($row->delete());
        try {
            $row->refresh();
            self::fail('Refreshed a deleted row');
        } catch (RecordNotFoundException) {
            self::assertSame('Local', $row->name);
            self::assertSame('Second', $row->getOriginal('name'));
        }
        $this->expectException(ModelException::class);
        $row->saveOrFail();
    }

    public function testFillRequiresExplicitPermissionEvenForKnownColumns(): void
    {
        $this->expectException(MassAssignmentException::class);
        (new CatalogueCategory())->fill(['name' => 'Unlisted']);
    }

    public function testFillRollsBackEarlierAssignmentsOnCastFailure(): void
    {
        $record = EditableCategory::create(['name' => 'Stored']);
        $record->name = 'Pending';
        try {
            $record->fill(['name' => 'Rejected', 'status' => 'invalid']);
            self::fail('Accepted an invalid enum');
        } catch (ModelException) {
            self::assertSame(['name' => 'Pending'], $record->getDirty());
            self::assertSame('Stored', $record->getOriginal('name'));
        }
    }

    public function testCreatePreservesValidationFailures(): void
    {
        $category = new #[Freshsauce\Model\Fillable('name')] class () extends App\Model\ValidatingCategory {
            use Freshsauce\Model\RecordHelpers;
        };
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Name is required');
        $category::create(['name' => '']);
    }

    public function testFailedFillRestoresReferencedValues(): void
    {
        $name = 'Before';
        $flag = false;
        $flags = (object) ['name' => &$flag];
        $record = new EditableCategory();
        $record->__unserialize(['data' => ['name' => &$name, 'status' => null], 'dirty' => $flags]);
        try {
            $record->fill(['name' => 'Rejected', 'status' => 'invalid']);
            self::fail('Accepted an invalid enum');
        } catch (ModelException) {
            self::assertSame('Before', $name);
            self::assertSame('Before', $record->name);
            self::assertSame(['name' => false], get_object_vars($flags));
            self::assertFalse($record->isDirty());
        }
    }

    public function testPrimaryKeyIsGuardedEvenIfExplicitlyListed(): void
    {
        $category = new #[Freshsauce\Model\Fillable('code')] class () extends Tests\Fixtures\Generated\CodedCategoryBase {
            use Freshsauce\Model\RecordHelpers;
        };
        $this->expectException(MassAssignmentException::class);
        $category->fill(['code' => 0]);
    }

    public function testRefreshRequiresAKey(): void
    {
        $this->expectException(MissingDataException::class);
        (new EditableCategory())->refresh();
    }

    public function testModelSubclassesCanShareTheInheritedConnection(): void
    {
        $category = $this->createCategory('Shared connection');

        $reloaded = App\Model\LegacyValidatingCategory::getById((int) $category->id);

        self::assertNotNull($reloaded);
        self::assertInstanceOf(App\Model\LegacyValidatingCategory::class, $reloaded);
        self::assertSame('Shared connection', $reloaded->name);
    }

    public function testGeneratedBaseMatchesTheLiveSchemaAndSupportsConsumerMethods(): void
    {
        $db = CatalogueCategory::$_db;
        self::assertNotNull($db);
        $generator = new ModelGenerator();
        $source = $generator->generate($db, 'coded_categories', Tests\Fixtures\Generated\CodedCategoryBase::class);
        self::assertStringEqualsFile(__DIR__ . '/../Fixtures/Generated/CodedCategoryBase.php', $source);

        $category = new CatalogueCategory();
        self::assertNull($category->code);
        $category->code = 42;
        self::assertTrue($category->insert(false, true));
        $loaded = CatalogueCategory::findOneByCode(42);
        self::assertNotNull($loaded);
        self::assertSame(42, $loaded->code);
        self::assertSame('Uncategorised', $loaded->label());
        $loaded->name = 'Books';
        self::assertTrue($loaded->save());
        self::assertSame('Books', CatalogueCategory::findByName(['Books'])[0]->label());
        self::assertSame(1, CatalogueCategory::countByCode(42));
    }

    public function testSubclassCanOverrideOneGeneratedCastAndInheritTheRest(): void
    {
        $model = new #[CastColumn('name', CategoryStatus::class)] class ([
            'code' => '42',
            'name' => 'published',
        ]) extends Tests\Fixtures\Generated\CodedCategoryBase {
        };
        self::assertSame(42, $model->code);
        self::assertTrue($model->insert(false, true));
        $loaded = $model::getById(42);
        self::assertNotNull($loaded);
        self::assertSame(CategoryStatus::Published, $loaded->__get('name'));
    }

    public function testCustomPrimaryKeyLifecycleWorksAcrossDrivers(): void
    {
        $category = new App\Model\CodedCategory([
            'code' => 42,
            'name' => 'Meaning',
        ]);

        self::assertTrue($category->insert(false, true));
        self::assertSame(42, (int) $category->code);

        $reloaded = App\Model\CodedCategory::getById(42);
        self::assertNotNull($reloaded);
        self::assertSame('Meaning', $reloaded->name);

        $reloaded->name = 'Updated meaning';
        self::assertTrue($reloaded->save());
        self::assertSame('Updated meaning', App\Model\CodedCategory::getById(42)?->name);
    }

    public function testMetadataRefreshAllowsNewColumnsWithoutReconnect(): void
    {
        $withoutRefresh = new App\Model\MetadataRefreshCategory([
            'name' => 'Before refresh',
            'description' => 'ignored until refresh',
        ]);
        self::assertFalse(isset($withoutRefresh->description));

        if (self::$driverName === 'mysql') {
            Freshsauce\Model\Model::execute(
                'ALTER TABLE `metadata_refresh_categories` ADD COLUMN `description` VARCHAR(120) NULL'
            );
        } elseif (self::$driverName === 'pgsql') {
            Freshsauce\Model\Model::execute(
                'ALTER TABLE "metadata_refresh_categories" ADD COLUMN "description" VARCHAR(120) NULL'
            );
        } elseif (self::$driverName === 'sqlite') {
            Freshsauce\Model\Model::execute(
                'ALTER TABLE `metadata_refresh_categories` ADD COLUMN `description` VARCHAR(120) NULL'
            );
        }

        App\Model\MetadataRefreshCategory::refreshTableMetadata();

        $withRefresh = new App\Model\MetadataRefreshCategory([
            'name' => 'After refresh',
            'description' => 'captured after refresh',
        ]);
        self::assertSame('captured after refresh', $withRefresh->description);
        self::assertTrue($withRefresh->save());
        self::assertSame('captured after refresh', App\Model\MetadataRefreshCategory::getById((int) $withRefresh->id)?->description);
    }

    public function testCaseDistinctPostgresColumnsCannotGenerateAmbiguousFinders(): void
    {
        if (self::$driverName !== 'pgsql') {
            self::markTestSkipped('Requires case-sensitive PostgreSQL column names.');
        }
        $db = App\Model\Category::$_db;
        self::assertNotNull($db);
        $db->exec('CREATE TABLE orm_phase3.items (id INTEGER PRIMARY KEY, item_name TEXT, "item_Name" TEXT)');
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('item_Name');
        (new ModelGenerator())->generate($db, 'orm_phase3.items', 'ItemBase');
    }

    public function testSchemaQualifiedPostgresTablesWork(): void
    {
        if (self::$driverName !== 'pgsql') {
            self::markTestSkipped('Schema-qualified table coverage is PostgreSQL-specific.');
        }

        $db = App\Model\SchemaQualifiedCategory::$_db;
        self::assertNotNull($db);
        $source = (new ModelGenerator())->generate($db, 'orm_phase3.schema_categories', 'ReportingCategoryBase');
        self::assertStringContainsString("protected static \$_tableName = 'orm_phase3.schema_categories';", $source);

        $category = new App\Model\SchemaQualifiedCategory([
            'name' => 'Namespaced category',
        ]);

        self::assertTrue($category->save());
        $reloaded = App\Model\SchemaQualifiedCategory::getById((int) $category->id);

        self::assertNotNull($reloaded);
        self::assertSame('Namespaced category', $reloaded->name);
    }

    public function testInsertAndUpdateCanOptOutOfAutomaticTimestamps(): void
    {
        $category = new App\Model\Category([
            'name' => 'No automatic timestamps',
        ]);

        self::assertTrue($category->insert(false));
        self::assertNull($category->created_at);
        self::assertNull($category->updated_at);

        $category->name = 'Still no automatic timestamps';
        self::assertTrue($category->update(false));
        self::assertNull($category->updated_at);

        $reloaded = App\Model\Category::getById((int) $category->id);
        self::assertNotNull($reloaded);
        self::assertNull($reloaded->created_at);
        self::assertNull($reloaded->updated_at);
    }

    public function testModelConfigurationCanDisableAutomaticTimestamps(): void
    {
        $category = new App\Model\DisabledTimestampCategory([
            'name' => 'Config-disabled timestamps',
        ]);

        self::assertTrue($category->save());
        self::assertNull($category->created_at);
        self::assertNull($category->updated_at);

        $category->name = 'Still config-disabled';
        self::assertTrue($category->save());
        self::assertNull($category->updated_at);

        $reloaded = App\Model\DisabledTimestampCategory::getById((int) $category->id);
        self::assertNotNull($reloaded);
        self::assertNull($reloaded->created_at);
        self::assertNull($reloaded->updated_at);
    }

    public function testCustomTimestampColumnsCanBeConfiguredPerModel(): void
    {
        $category = new App\Model\CustomTimestampCategory([
            'name' => 'Custom timestamps',
        ]);

        self::assertTrue($category->save());
        self::assertNotEmpty($category->created_on);
        self::assertNotEmpty($category->modified_on);

        $createdOn = $category->created_on;
        $modifiedOn = $category->modified_on;

        $category->name = 'Custom timestamps updated';
        sleep(1);
        self::assertTrue($category->save());
        self::assertSame($createdOn, $category->created_on);
        self::assertNotSame($modifiedOn, $category->modified_on);

        $reloaded = App\Model\CustomTimestampCategory::getById((int) $category->id);
        self::assertNotNull($reloaded);
        self::assertSame($category->created_on, $reloaded->created_on);
        self::assertSame($category->modified_on, $reloaded->modified_on);
    }

    public function testAttributeCastingPersistsAndHydratesSupportedTypes(): void
    {
        $publishedAt = new DateTimeImmutable('2026-03-08 15:16:17', new DateTimeZone('UTC'));
        $category = new App\Model\CastedCategory([
            'name' => 'Casted',
            'quantity' => '7',
            'rating' => '4.5',
            'is_active' => '1',
            'published_at' => $publishedAt,
            'meta_array' => ['tags' => ['fiction', 'history'], 'count' => 2],
            'meta_object' => (object) ['featured' => true, 'score' => 9],
        ]);

        self::assertSame(7, $category->quantity);
        self::assertSame(4.5, $category->rating);
        self::assertTrue($category->is_active);
        self::assertInstanceOf(DateTimeImmutable::class, $category->published_at);
        self::assertSame('2026-03-08 15:16:17', $category->published_at->format('Y-m-d H:i:s'));
        self::assertIsArray($category->meta_array);
        self::assertIsObject($category->meta_object);

        self::assertTrue($category->save());

        $reloaded = App\Model\CastedCategory::getById((int) $category->id);
        self::assertNotNull($reloaded);
        self::assertSame(7, $reloaded->quantity);
        self::assertSame(4.5, $reloaded->rating);
        self::assertTrue($reloaded->is_active);
        self::assertInstanceOf(DateTimeImmutable::class, $reloaded->published_at);
        self::assertSame('2026-03-08 15:16:17', $reloaded->published_at->format('Y-m-d H:i:s'));
        self::assertSame(['tags' => ['fiction', 'history'], 'count' => 2], $reloaded->meta_array);
        $metaObject = $reloaded->meta_object;
        self::assertInstanceOf(stdClass::class, $metaObject);
        self::assertTrue($metaObject->featured);
        self::assertSame(9, $metaObject->score);
    }

    public function testLegacyCastAliasesStillRoundTrip(): void
    {
        $model = new class ([
            'rating' => '2.5',
            'quantity' => '7',
            'meta_array' => ['name' => 'books'],
            'meta_object' => (object) ['featured' => true],
        ]) extends \Freshsauce\Model\Model {
            protected static $_tableName = 'casted_categories';
            protected static array $_casts = [
                'rating' => 'double',
                'quantity' => 'real',
                'meta_array' => 'json_array',
                'meta_object' => 'json_object',
            ];
        };
        self::assertTrue($model->save());
        $loaded = $model::first();
        self::assertNotNull($loaded);
        self::assertSame(2.5, $loaded->__get('rating'));
        self::assertSame(7.0, $loaded->__get('quantity'));
        self::assertSame(['name' => 'books'], $loaded->__get('meta_array'));
        self::assertEquals((object) ['featured' => true], $loaded->__get('meta_object'));
    }

    public function testOnlySuppliedFieldsOverrideDatabaseDefaults(): void
    {
        $category = new TypedCategory();
        self::assertNull($category->quantity);
        self::assertFalse($category->isFieldDirty('quantity'));
        self::assertTrue($category->save());
        self::assertIsInt($category->id);
        self::assertSame(CategoryRank::Featured, TypedCategory::getById($category->id)?->quantity);

        $explicit = new TypedCategory(['quantity' => null]);
        self::assertTrue($explicit->isFieldDirty('quantity'));
        self::assertTrue($explicit->save());
        self::assertSame([null], TypedCategory::pluck('quantity', 'id = ?', [$explicit->id]));
    }

    public function testApplicationDefaultsAreCastAndOverrideSqlDefaultsOnInsert(): void
    {
        $category = new DefaultedCategory(['name' => 'Books']);
        self::assertSame(CategoryRank::Standard, $category->quantity);
        self::assertSame(4.5, $category->rating);
        self::assertTrue($category->isDirty('quantity'));
        self::assertSame([], $category->getOriginal());
        self::assertTrue($category->save());
        self::assertFalse($category->isDirty());
        self::assertSame(CategoryRank::Standard, $category->getOriginal('quantity'));

        $stored = TypedCategory::first();
        self::assertNotNull($stored);
        self::assertSame(CategoryRank::Standard, $stored->quantity);
        self::assertSame(CategoryStatus::Draft, $stored->status);
        self::assertTrue($stored->is_active);
        self::assertSame(4.5, $stored->rating);
    }

    public function testPackageCanOverrideAnInheritedDefaultWithSqlNull(): void
    {
        $category = new class () extends DefaultedCategory {
            protected static function defaultsForNewModel(): array
            {
                return ['quantity' => null] + parent::defaultsForNewModel();
            }
        };
        self::assertTrue($category->save());
        $stored = TypedCategory::first();
        self::assertNotNull($stored);
        self::assertNull($stored->quantity);
        self::assertSame(CategoryStatus::Draft, $stored->status);
    }

    public function testDefaultCannotTurnAnInsertIntoAnUpdate(): void
    {
        $this->expectException(ConfigurationException::class);
        new class () extends TypedCategory {
            protected static function defaultsForNewModel(): array
            {
                return ['id' => 1];
            }
        };
    }

    public function testExplicitInputWinsAndReloadDoesNotReapplyDefaults(): void
    {
        $category = new DefaultedCategory([
            'quantity' => null,
            'status' => CategoryStatus::Published,
            'is_active' => false,
            'rating' => 0,
        ]);
        self::assertTrue($category->save());
        $loaded = DefaultedCategory::first();
        self::assertNotNull($loaded);
        self::assertNull($loaded->quantity);
        self::assertSame(CategoryStatus::Published, $loaded->status);
        self::assertFalse($loaded->is_active);
        self::assertSame(0.0, $loaded->rating);
        self::assertFalse($loaded->isDirty());

        $loaded->hydrate(['name' => 'Edited']);
        self::assertSame(['name' => 'Edited'], $loaded->getDirty());
    }

    public function testPartialUpdateDoesNotReplaceExistingValuesWithModelDefaults(): void
    {
        $existing = new TypedCategory(['name' => 'Initial', 'is_active' => false]);
        self::assertTrue($existing->save());
        self::assertNotNull($existing->id);
        $edit = new DefaultedCategory(['id' => $existing->id, 'name' => 'Edited']);
        self::assertTrue($edit->save());

        $loaded = DefaultedCategory::getById($existing->id);
        self::assertNotNull($loaded);
        self::assertSame('Edited', $loaded->name);
        self::assertSame(CategoryRank::Featured, $loaded->quantity);
        self::assertNull($loaded->status);
        self::assertFalse($loaded->is_active);
        self::assertFalse($loaded->isDirty());
    }

    public function testAssigningAnExistingKeyLaterPreservesOnlyExplicitEdits(): void
    {
        $existing = new TypedCategory(['status' => CategoryStatus::Published, 'is_active' => false]);
        self::assertTrue($existing->save());
        self::assertNotNull($existing->id);

        $edit = new DefaultedCategory(['name' => 'Renamed']);
        $edit->rating = 4.5; // Explicitly choose the same value as the default.
        $edit->id = $existing->id;
        self::assertFalse($edit->isDirty('status'));
        self::assertTrue($edit->save());

        $stored = TypedCategory::getById($existing->id);
        self::assertNotNull($stored);
        self::assertSame('Renamed', $stored->name);
        self::assertSame(4.5, $stored->rating);
        self::assertSame(CategoryStatus::Published, $stored->status);
        self::assertFalse($stored->is_active);
        self::assertSame(CategoryRank::Featured, $stored->quantity);
    }

    public function testUtcAndBooleanStorage(): void
    {
        $instant = new DateTimeImmutable('2026-01-01T01:30:00+02:00');
        $category = new TypedCategory([
            'is_active' => false,
            'published_at' => $instant,
            'effective_date' => $instant,
        ]);
        self::assertTrue($category->save());
        self::assertSame('2025-12-31 23:30:00', TypedCategory::pluck('published_at')[0]);
        self::assertSame('2026-01-01', TypedCategory::pluck('effective_date')[0]);
        self::assertContains(TypedCategory::pluck('is_active')[0], [false, 0, '0']);
        self::assertSame('+02:00', $instant->format('P'));

        $loaded = TypedCategory::first();
        self::assertNotNull($loaded);
        self::assertSame($instant->getTimestamp(), $loaded->published_at?->getTimestamp());
        self::assertSame('2026-01-01 00:00:00', $loaded->effective_date?->format('Y-m-d H:i:s'));
        self::assertFalse($loaded->is_active);
        $loaded->is_active = true;
        self::assertTrue($loaded->save());
        self::assertTrue(TypedCategory::first()?->is_active);
    }

    public function testTypedCastsRoundTripAndPreserveNulls(): void
    {
        $category = new TypedCategory([
            'name' => 123,
            'quantity' => '0',
            'status' => 'draft',
            'code' => new CategoryCode('ABC'),
            'price' => '12345678901234567890.1200',
            'meta_array' => ['featured' => false],
            'meta_object' => (object) ['id' => 7],
            'rating' => '4.5',
        ]);
        self::assertSame('123', $category->name);
        self::assertSame(CategoryStatus::Draft, $category->status);
        self::assertSame(CategoryRank::Standard, $category->quantity);
        self::assertTrue($category->save());
        self::assertSame(['abc'], TypedCategory::pluck('code'));
        self::assertSame(['draft'], TypedCategory::pluck('status'));

        $loaded = TypedCategory::first();
        self::assertNotNull($loaded);
        self::assertSame($category->id, $loaded->id);
        self::assertSame(CategoryStatus::Draft, $loaded->status);
        self::assertSame(CategoryRank::Standard, $loaded->quantity);
        self::assertSame('ABC', $loaded->code?->value);
        self::assertFalse($loaded->isFieldDirty('code'));
        self::assertSame('12345678901234567890.1200', $loaded->price);
        self::assertSame(4.5, $loaded->rating);
        self::assertSame(['featured' => false], $loaded->meta_array);
        self::assertEquals((object) ['id' => 7], $loaded->meta_object);

        $loaded->status = CategoryStatus::Published;
        $loaded->quantity = null;
        $loaded->code = null;
        self::assertTrue($loaded->save());
        $updated = TypedCategory::first();
        self::assertNotNull($updated);
        self::assertSame(CategoryStatus::Published, $updated->status);
        self::assertNull($updated->code);
        self::assertNull($updated->quantity);
    }

    public function testChildAttributesOverrideInheritedCastsAndRespectExplicitMap(): void
    {
        $child = new #[CastColumn('price', 'int')] #[CastColumn('name', Cast::Integer)] class ([
            'price' => '23', 'status' => 'draft', 'name' => 123,
        ]) extends TypedCategory {
        };

        self::assertSame(23, $child->toArray()['price']);
        self::assertSame(CategoryStatus::Draft, $child->status);
        self::assertSame('123', $child->name);
        self::assertSame('23', (new TypedCategory(['price' => '23']))->price);
    }

    public function testDuplicateCastAttributesFailClearly(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('Duplicate CastColumn for [price]');
        new #[CastColumn('price', 'int')] #[CastColumn('price', 'float')] class extends TypedCategory {
        };
    }

    public function testInvalidEnumValueIsRejectedOnRead(): void
    {
        TypedCategory::execute('INSERT INTO casted_categories (status) VALUES (?)', ['unknown']);
        $this->expectException(ModelException::class);
        $this->expectExceptionMessage('[status]');
        TypedCategory::first();
    }

    public function testInvalidIntegerEnumInputCannotBecomeZero(): void
    {
        $this->expectException(ModelException::class);
        new TypedCategory(['quantity' => 'invalid']);
    }

    public function testDecimalCastRejectsLossyFloats(): void
    {
        $this->expectException(ModelException::class);
        new TypedCategory(['price' => 0.1]);
    }

    public function testSingleFieldLookupValidatesOrdering(): void
    {
        $this->expectException(ConfigurationException::class);
        TypedCategory::fetchOneWhereMatchingSingleField('name', ['books'], 'ASC, id');
    }

    public function testModelsWithoutTimestampColumnsSaveNormally(): void
    {
        $category = new App\Model\UntimedCategory([
            'name' => 'Untimed',
        ]);

        self::assertTrue($category->save());
        self::assertNotNull($category->id);
        self::assertSame('Untimed', App\Model\UntimedCategory::getById($category->id)?->name);
    }

    public function testUpdateTreatsExistingRowAsSuccessWhenDriverReportsZeroChangedRows(): void
    {
        $category = $this->createCategory('No-op update');
        $category->name = 'No-op update';

        self::assertTrue($category->update(false));
        self::assertFalse($category->isFieldDirty('name'));
    }

    public function testFocusedQueryHelpers(): void
    {
        self::assertFalse(App\Model\Category::exists());
        self::assertFalse(App\Model\Category::existsWhere('name = ?', ['Alpha']));

        $this->createCategory('Alpha');
        $this->createCategory('Gamma');
        $this->createCategory('Beta');

        self::assertTrue(App\Model\Category::exists());
        self::assertTrue(App\Model\Category::existsWhere('name = ?', ['Alpha']));
        self::assertFalse(App\Model\Category::existsWhere('name = ?', ['Delta']));

        $ordered = App\Model\Category::fetchAllWhereOrderedBy('name', 'DESC');
        self::assertSame(['Gamma', 'Beta', 'Alpha'], array_map(
            static fn (App\Model\Category $category): ?string => $category->name,
            $ordered
        ));

        $top = App\Model\Category::fetchOneWhereOrderedBy('name', 'DESC');
        self::assertNotNull($top);
        self::assertSame('Gamma', $top->name);

        $names = App\Model\Category::pluck('name', '', [], 'name', 'ASC', 2);
        self::assertSame(['Alpha', 'Beta'], $names);
    }

    public function testDynamicFindersCamelCase(): void
    {
        $_names = [
            'Camel_' . uniqid('a_', true),
            'Camel_' . uniqid('b_', true),
        ];
        foreach ($_names as $_name) {
            $this->createCategory($_name);
        }

        $categories = App\Model\Category::findByName($_names);
        self::assertCount(count($_names), $categories);

        $one = App\Model\Category::findOneByName($_names[0]);
        self::assertNotNull($one);
        self::assertSame($_names[0], $one->name);

        $first = App\Model\Category::firstByName($_names);
        self::assertNotNull($first);
        self::assertContains($first->name, $_names);

        $last = App\Model\Category::lastByName($_names);
        self::assertNotNull($last);
        self::assertContains($last->name, $_names);

        $count = App\Model\Category::countByName($_names);
        self::assertSame(count($_names), $count);
    }

    public function testDynamicFindersCamelCaseResolveSnakeCaseColumns(): void
    {
        $category = $this->createCategory('Timestamp_' . uniqid('', true));
        $one = App\Model\Category::findOneByUpdatedAt($category->updated_at);
        self::assertNotNull($one);
        self::assertSame((int) $category->id, (int) $one->id);
    }

    public function testDynamicFindersSnakeCaseEmitDeprecation(): void
    {
        $_names = [
            'Snake_' . uniqid('a_', true),
            'Snake_' . uniqid('b_', true),
        ];
        foreach ($_names as $_name) {
            $this->createCategory($_name);
        }

        self::assertSame(count($_names), $this->captureUserDeprecation(
            'Dynamic snake_case model methods are deprecated. Use countByName instead of count_by_name.',
            static fn () => App\Model\Category::__callStatic('count_by_name', [$_names])
        ));

        /** @var App\Model\Category[] $categories */
        $categories = $this->captureUserDeprecation(
            'Dynamic snake_case model methods are deprecated. Use findByName instead of find_by_name.',
            static fn () => App\Model\Category::__callStatic('find_by_name', [$_names])
        );
        self::assertCount(count($_names), $categories);

        /** @var App\Model\Category|null $one */
        $one = $this->captureUserDeprecation(
            'Dynamic snake_case model methods are deprecated. Use findOneByName instead of findOne_by_name.',
            static fn () => App\Model\Category::__callStatic('findOne_by_name', [$_names[0]])
        );
        self::assertNotNull($one);
        self::assertSame($_names[0], $one->name);

        /** @var App\Model\Category|null $first */
        $first = $this->captureUserDeprecation(
            'Dynamic snake_case model methods are deprecated. Use firstByName instead of first_by_name.',
            static fn () => App\Model\Category::__callStatic('first_by_name', [$_names])
        );
        self::assertNotNull($first);
        self::assertContains($first->name, $_names);

        /** @var App\Model\Category|null $last */
        $last = $this->captureUserDeprecation(
            'Dynamic snake_case model methods are deprecated. Use lastByName instead of last_by_name.',
            static fn () => App\Model\Category::__callStatic('last_by_name', [$_names])
        );
        self::assertNotNull($last);
        self::assertContains($last->name, $_names);
    }

    public function testInsertAllowsExplicitPrimaryKey(): void
    {
        $category = new App\Model\Category([
            'id' => 999,
            'name' => 'With explicit id',
        ]);

        self::assertTrue($category->insert(false, true));
        self::assertSame(999, (int) $category->id);
        self::assertSame(999, (int) App\Model\Category::getById(999)?->id);
    }

    public function testUtilityHelpers(): void
    {
        self::assertSame('?,?,?', App\Model\Category::createInClausePlaceholders([1, 2, 3]));
        self::assertSame('1970-01-01 00:00:00', App\Model\Category::datetimeToMysqldatetime('not-a-date'));
        self::assertSame('2023-11-14 22:13:20', App\Model\Category::datetimeToMysqldatetime(1700000000));
    }

    public function testUnknownDynamicMethodThrows(): void
    {
        $this->expectException(InvalidDynamicMethodException::class);
        $this->expectExceptionMessage('Freshsauce\Model\Model not such static method[doesNotExist]');

        App\Model\Category::__callStatic('doesNotExist', ['value']);
    }

    public function testDynamicFindersRejectUnknownFieldsBeforeRunningSql(): void
    {
        $this->expectException(UnknownFieldException::class);
        $this->expectExceptionMessage('Unknown field [DoesNotExist] for model App\Model\Category');

        App\Model\Category::__callStatic('findByDoesNotExist', ['value']);
    }

    public function testDynamicFindersHandleEmptyMatchArrays(): void
    {
        $this->createCategory('Empty array control');

        self::assertSame([], App\Model\Category::findByName([]));
        self::assertNull(App\Model\Category::findOneByName([]));
        self::assertNull(App\Model\Category::firstByName([]));
        self::assertNull(App\Model\Category::lastByName([]));
        self::assertSame(0, App\Model\Category::countByName([]));
        self::assertSame([], App\Model\Category::fetchAllWhereMatchingSingleField('name', []));
        self::assertNull(App\Model\Category::fetchOneWhereMatchingSingleField('name', [], 'ASC'));
    }

    public function testInstanceValidationHooksCanInspectCurrentState(): void
    {
        $category = new App\Model\ValidatingCategory([
            'name' => 'Validated insert',
        ]);

        self::assertTrue($category->save());
        self::assertSame(
            ['save:Validated insert', 'insert:Validated insert'],
            App\Model\ValidatingCategory::$validationLog
        );

        App\Model\ValidatingCategory::$validationLog = [];
        $category->name = 'Validated update';
        self::assertTrue($category->save());
        self::assertSame(
            ['save:Validated update', 'update:Validated update'],
            App\Model\ValidatingCategory::$validationLog
        );
    }

    public function testInstanceValidationHooksCanRejectWrites(): void
    {
        $category = new App\Model\ValidatingCategory([
            'name' => '   ',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Name is required');
        $category->save();
    }

    public function testLegacyStaticValidationRemainsSupported(): void
    {
        $category = new App\Model\LegacyValidatingCategory([
            'name' => 'Legacy validation',
        ]);

        self::assertTrue($category->save());
        $category->name = 'Legacy validation updated';
        self::assertTrue($category->save());

        self::assertSame(2, App\Model\LegacyValidatingCategory::$validateCalls);
    }

    public function testStrictFieldModeRejectsUnknownFieldsWhenConfiguredPerModel(): void
    {
        $category = new App\Model\StrictCategory();

        $this->expectException(UnknownFieldException::class);
        $this->expectExceptionMessage('Unknown field [unknown_field] for model App\Model\StrictCategory');
        $category->__set('unknown_field', 'nope');
    }

    public function testStrictFieldModeCanBeEnabledAtRuntime(): void
    {
        App\Model\Category::useStrictFields(true);

        try {
            $category = new App\Model\Category();

            $this->expectException(UnknownFieldException::class);
            $this->expectExceptionMessage('Unknown field [unknown_field] for model App\Model\Category');
            $category->__set('unknown_field', 'nope');
        } finally {
            App\Model\Category::useStrictFields(false);
        }
    }

    public function testStrictFieldModeStillAllowsRealFields(): void
    {
        $category = new App\Model\StrictCategory();
        $category->__set('updatedAt', '2026-03-08 12:00:00');

        self::assertSame('2026-03-08 12:00:00', $category->updated_at);
        self::assertTrue($category->isFieldDirty('updated_at'));
    }

    public function testTransactionHelperCommitsOnSuccess(): void
    {
        $id = App\Model\Category::transaction(function (): int {
            $category = new App\Model\Category([
                'name' => 'Transactional commit',
            ]);
            $category->save();

            return (int) $category->id;
        });

        self::assertSame(1, App\Model\Category::count());
        self::assertSame('Transactional commit', App\Model\Category::getById($id)?->name);
    }

    public function testTransactionHelperRollsBackOnFailure(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Force rollback');

        try {
            App\Model\Category::transaction(function (): void {
                $category = new App\Model\Category([
                    'name' => 'Transactional rollback',
                ]);
                self::assertTrue($category->save());
                self::assertSame(1, App\Model\Category::count());

                throw new RuntimeException('Force rollback');
            });
        } finally {
            self::assertSame(0, App\Model\Category::count());
        }
    }

    public function testManualTransactionWrappersOperateOnCurrentConnection(): void
    {
        self::assertTrue(App\Model\Category::beginTransaction());

        $category = new App\Model\Category([
            'name' => 'Manual transaction',
        ]);
        self::assertTrue($category->save());
        self::assertTrue(App\Model\Category::rollBack());
        self::assertSame(0, App\Model\Category::count());

        self::assertTrue(App\Model\Category::beginTransaction());

        $category = new App\Model\Category([
            'name' => 'Manual transaction committed',
        ]);
        self::assertTrue($category->save());
        self::assertTrue(App\Model\Category::commit());
        self::assertSame(1, App\Model\Category::count());
    }

    private function captureUserDeprecation(string $expectedMessage, callable $callback): mixed
    {
        $result = null;
        $captured = null;

        set_error_handler(static function (int $severity, string $message) use (&$captured): bool {
            if ($severity !== E_USER_DEPRECATED) {
                return false;
            }
            $captured = $message;
            return true;
        });

        try {
            $result = $callback();
        } finally {
            restore_error_handler();
        }

        self::assertSame($expectedMessage, $captured);

        return $result;
    }
}
