<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Model\DefaultedCategory;
use Freshsauce\Model\Fillable;
use Freshsauce\Model\HasQuery;
use Freshsauce\Model\RecordHelpers;

#[Fillable('name', 'status')]
class EditableCategory extends DefaultedCategory
{
    use HasQuery;
    use RecordHelpers;
}
