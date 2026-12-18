<?php

declare(strict_types=1);

namespace App\Model;

/**
 * @method static list<self> findByName(string|list<string> $match)
 * @method static self|null findOneByName(string|list<string> $match)
 * @method static self|null firstByName(string|list<string> $match)
 * @method static self|null lastByName(string|list<string> $match)
 * @method static int countByName(string|list<string> $match)
 * @method static self|null findOneByUpdatedAt(string|null $match)
 * Legacy snake_case dynamic methods remain temporarily supported and emit deprecation notices.
 * @property int|null $id primary key
 * @property string|null $name category name
 * @property string|null $updated_at mysql datetime string
 * @property string|null $created_at mysql datetime string
 *
 * @inheritdoc
 */
class Category extends \Freshsauce\Model\Model
{
    protected static array $_casts = ['id' => 'integer'];

    protected static $_tableName = 'categories'; // database table name

}
