<?php

declare(strict_types=1);

namespace Freshsauce\Model;

enum Cast: string
{
    case Integer = 'integer';
    case Float = 'float';
    case String = 'string';
    case Boolean = 'boolean';
    case Date = 'date';
    case DateTime = 'datetime';
    case JsonArray = 'array';
    case JsonObject = 'object';
    case Decimal = 'decimal';
}
