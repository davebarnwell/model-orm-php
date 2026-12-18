<?php

declare(strict_types=1);

namespace Tests\PHPStan;

use Tests\Fixtures\CatalogueCategory;
use Tests\Fixtures\EditableCategory;
use Tests\Fixtures\PublicCategory;
use App\Model\Category;
use App\Model\DefaultedCategory;
use App\Model\TypedCategory;

use function PHPStan\Testing\assertType;

// Analysed by PHPStan only. No database connection is needed.
function modelTypes(TypedCategory $category): void
{
    assertType('stdClass', (new PublicCategory())->jsonSerialize());
    $query = CatalogueCategory::query()->where('name', 'Books')->whereIn('code', [1, 2])->orderBy('code');
    assertType('Freshsauce\Model\Query<Tests\Fixtures\CatalogueCategory>', $query);
    assertType('list<Tests\Fixtures\CatalogueCategory>', $query->limit(10)->offset(20)->get());
    assertType('Tests\Fixtures\CatalogueCategory|null', $query->first());
    assertType('int', $query->count());
    assertType('bool', $query->exists());
    foreach ($query->stream() as $result) {
        assertType('Tests\Fixtures\CatalogueCategory', $result);
    }
    assertType('Tests\Fixtures\EditableCategory', EditableCategory::create(['name' => 'Books']));
    assertType('Tests\Fixtures\CatalogueCategory', CatalogueCategory::getByIdOrFail(42));
    assertType('Tests\Fixtures\EditableCategory', (new EditableCategory())->fill(['name' => 'Books'])->saveOrFail()->refresh());
    assertType('int|null', (new CatalogueCategory())->code);
    assertType('Tests\Fixtures\CatalogueCategory|null', CatalogueCategory::findOneByCode(42));
    assertType('list<Tests\Fixtures\CatalogueCategory>', CatalogueCategory::findByName(['Books']));
    assertType('int', CatalogueCategory::countByName('Books'));
    foreach (CatalogueCategory::streamWhere() as $index => $row) {
        assertType('int', $index);
        assertType('Tests\Fixtures\CatalogueCategory', $row);
        assertType('int|null', $row->code);
    }
    assertType('App\Model\CategoryStatus|null', $category->status);
    assertType('App\Model\CategoryRank|null', (new DefaultedCategory())->quantity);
    assertType('App\Model\DefaultedCategory|null', DefaultedCategory::first());
    assertType('App\Model\CategoryCode|null', $category->code);
    assertType('DateTimeImmutable|null', $category->published_at);
    assertType('numeric-string|null', $category->price);
    assertType('array<mixed>', $category->getOriginal());
    assertType('array<mixed>', $category->getDirty());
    assertType('list<App\Model\Category>', Category::find(1));
    assertType('list<App\Model\Category>', Category::findByName('books'));
    assertType('list<App\Model\Category>', Category::fetchAllWhere());
    assertType('list<App\Model\Category>', Category::fetchAllWhereOrderedBy('name'));
    assertType('list<App\Model\Category>', Category::fetchWhere());
    assertType('App\Model\Category|null', Category::fetchWhere(limitOne: true));
    assertType('App\Model\TypedCategory', TypedCategory::transaction(static fn () => $category));
}
