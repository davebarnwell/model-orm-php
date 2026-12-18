<?php

declare(strict_types=1);

namespace App\Model;

use Freshsauce\Model\Cast;
use Freshsauce\Model\CastColumn;
use Freshsauce\Model\Model;

/**
 * @property int|null $id
 * @property string|null $name
 * @property CategoryRank|null $quantity
 * @property CategoryStatus|null $status
 * @property bool|null $is_active
 * @property \DateTimeImmutable|null $published_at
 * @property \DateTimeImmutable|null $effective_date
 * @property numeric-string|null $price
 * @property CategoryCode|null $code
 * @property array<mixed>|null $meta_array
 * @property object|null $meta_object
 * @property float|null $rating
 */
#[CastColumn('status', CategoryStatus::class)]
#[CastColumn('code', CategoryCodeCast::class)]
#[CastColumn('price', Cast::Decimal)]
class TypedCategory extends Model
{
    protected static $_tableName = 'casted_categories';

    protected static array $_casts = [
        'id' => Cast::Integer,
        'name' => Cast::String,
        'quantity' => CategoryRank::class,
        'is_active' => Cast::Boolean,
        'published_at' => Cast::DateTime,
        'effective_date' => Cast::Date,
        'meta_array' => Cast::JsonArray,
        'meta_object' => Cast::JsonObject,
        'rating' => Cast::Float,
    ];
}
