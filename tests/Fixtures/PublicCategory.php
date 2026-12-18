<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Model\TypedCategory;
use Freshsauce\Model\JsonFields;
use Freshsauce\Model\JsonOutput;

#[JsonFields('name', 'quantity', 'status', 'published_at', 'effective_date', 'meta_object', 'meta_array')]
class PublicCategory extends TypedCategory implements \JsonSerializable
{
    use JsonOutput;
}
