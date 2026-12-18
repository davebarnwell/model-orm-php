<?php

declare(strict_types=1);

use Freshsauce\Model\Internal\SqlDialect;
use PHPUnit\Framework\TestCase;

final class SqlDialectTest extends TestCase
{
    public function testDriverSpecificDefaultInserts(): void
    {
        $mysql = new SqlDialect('mysql');
        $postgres = new SqlDialect('pgsql');
        $sqlite = new SqlDialect('sqlite');

        self::assertSame('INSERT INTO items () VALUES ()', $mysql->insert('items', [], [], 'id'));
        self::assertSame('INSERT INTO items DEFAULT VALUES RETURNING id', $postgres->insert('items', [], [], 'id'));
        self::assertSame('INSERT INTO items DEFAULT VALUES', $sqlite->insert('items', [], [], 'id'));
        self::assertTrue($mysql->supportsWriteLimit());
        self::assertFalse($postgres->supportsWriteLimit());
        self::assertFalse($sqlite->supportsWriteLimit());
        self::assertSame('`', $mysql->identifierQuote());
        self::assertSame('"', $postgres->identifierQuote());
    }

    public function testPostgresKeepsQuotedNamesAndExplicitNull(): void
    {
        self::assertSame(
            'INSERT INTO "shop"."items" ("name", "code") VALUES (?, NULL) RETURNING "key"',
            (new SqlDialect('pgsql'))->insert('"shop"."items"', ['"name"', '"code"'], ['?', 'NULL'], '"key"')
        );
    }
}
