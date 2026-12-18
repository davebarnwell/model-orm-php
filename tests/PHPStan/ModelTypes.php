<?php

declare(strict_types=1);

namespace Tests\PHPStan;

use App\Model\Category;
use App\Model\TypedCategory;

use function PHPStan\Testing\assertType;

// Analysed by PHPStan only. No database connection is needed.
function modelTypes(TypedCategory $category): void
{
    assertType('App\Model\CategoryStatus|null', $category->status);
    assertType('App\Model\CategoryCode|null', $category->code);
    assertType('DateTimeImmutable|null', $category->published_at);
    assertType('numeric-string|null', $category->price);
    assertType('array<string, mixed>', $category->getOriginal());
    assertType('array<string, mixed>', $category->getDirty());
    assertType('list<App\Model\Category>', Category::find(1));
    assertType('list<App\Model\Category>', Category::findByName('books'));
    assertType('list<App\Model\Category>', Category::fetchAllWhere());
    assertType('list<App\Model\Category>', Category::fetchAllWhereOrderedBy('name'));
    assertType('list<App\Model\Category>', Category::fetchWhere());
    assertType('App\Model\Category|null', Category::fetchWhere(limitOne: true));
    assertType('App\Model\TypedCategory', TypedCategory::transaction(static fn () => $category));
}
