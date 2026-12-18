<?php

declare(strict_types=1);

use App\Model\CategoryCodeCast;
use App\Model\CategoryRank;
use App\Model\CategoryStatus;
use App\Model\TypedCategory;
use Freshsauce\Model\Cast;
use Freshsauce\Model\Exception\ModelException;
use Freshsauce\Model\Internal\CastResolver;
use PHPUnit\Framework\TestCase;

final class CastResolverTest extends TestCase
{
    public function testMapChangesAreVisibleAfterReadingAttributes(): void
    {
        self::assertSame('decimal', CastResolver::nameFor(TypedCategory::class, 'price', []));
        self::assertSame('string', CastResolver::nameFor(TypedCategory::class, 'price', ['price' => Cast::String]));
        self::assertNull(CastResolver::nameFor(TypedCategory::class, 'unknown', []));
    }

    public function testCasterIsReused(): void
    {
        self::assertSame(CastResolver::caster(CategoryCodeCast::class), CastResolver::caster(CategoryCodeCast::class));
    }

    public function testIntegerStringsAndWrongEnumTypes(): void
    {
        self::assertSame(
            CategoryRank::Featured,
            CastResolver::enumValue(TypedCategory::class, 'quantity', CategoryRank::class, '7')
        );
        $this->expectException(ModelException::class);
        $this->expectExceptionMessage('[quantity]');
        CastResolver::enumValue(TypedCategory::class, 'quantity', CategoryRank::class, CategoryStatus::Draft);
    }
}
