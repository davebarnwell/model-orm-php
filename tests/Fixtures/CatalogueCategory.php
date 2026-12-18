<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Freshsauce\Model\HasQuery;
use Freshsauce\Model\RecordHelpers;
use Tests\Fixtures\Generated\CodedCategoryBase;

final class CatalogueCategory extends CodedCategoryBase
{
    use HasQuery;
    use RecordHelpers;

    public function label(): string
    {
        return $this->name ?? 'Uncategorised';
    }
}
