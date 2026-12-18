<?php

declare(strict_types=1);

use Freshsauce\Model\Exception\ConfigurationException;
use Freshsauce\Model\Generator\ModelGenerator;
use PHPUnit\Framework\TestCase;

final class ModelGeneratorTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('Requires pdo_sqlite.');
        }
        $this->db = new PDO('sqlite::memory:');
    }

    public function testRequiredColumnsAllowUnsavedNullAndUncertainTypesStayUncast(): void
    {
        $this->db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, item_name TEXT NOT NULL, price DECIMAL(20, 4))');
        $source = (new ModelGenerator())->generate($this->db, 'products', 'Shop\ProductBase');
        self::assertStringContainsString('@property string|null $item_name', $source);
        self::assertStringContainsString('findByItemName(string|list<string> $match)', $source);
        self::assertStringContainsString('@property mixed $price', $source);
        self::assertStringNotContainsString("'price' =>", $source);
    }

    public function testCompositeKeysCannotSilentlyBecomeSingleColumnUpdates(): void
    {
        $this->db->exec('CREATE TABLE memberships (user_id INTEGER, group_id INTEGER, PRIMARY KEY (user_id, group_id))');
        $this->expectException(ConfigurationException::class);
        (new ModelGenerator())->generate($this->db, 'memberships', 'MembershipBase');
    }

    public function testAmbiguousFinderNamesAreRejected(): void
    {
        $this->db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, item_name TEXT, itemName TEXT)');
        $this->expectException(ConfigurationException::class);
        (new ModelGenerator())->generate($this->db, 'products', 'ProductBase');
    }

    public function testFinderCannotShadowAnInheritedMethod(): void
    {
        $this->db->exec('CREATE TABLE settings (id INTEGER PRIMARY KEY, field TEXT)');
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('countByField');
        (new ModelGenerator())->generate($this->db, 'settings', 'SettingBase');
    }

    public function testColumnCannotShadowTheModelsProtectedDataStore(): void
    {
        $this->db->exec('CREATE TABLE events (id INTEGER PRIMARY KEY, data TEXT)');
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('data');
        (new ModelGenerator())->generate($this->db, 'events', 'EventBase');
    }
}
