<?php

declare(strict_types=1);

namespace App\Model;

/**
 * @property int|null $id
 * @property string|null $name
 */
class IsolatedConnectionCategoryB extends \Freshsauce\Model\Model
{
    public static $_db;

    protected static array $_casts = ['id' => 'integer'];

    protected static $_tableName = 'items';
}
