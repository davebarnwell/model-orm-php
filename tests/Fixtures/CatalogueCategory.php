<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Tests\Fixtures\Generated\CodedCategoryBase;

final class CatalogueCategory extends CodedCategoryBase
{
    public function label(): string
    {
        return $this->name ?? 'Uncategorised';
    }
}
