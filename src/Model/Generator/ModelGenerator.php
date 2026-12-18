<?php

declare(strict_types=1);

namespace Freshsauce\Model\Generator;

use Freshsauce\Model\Cast;
use Freshsauce\Model\Exception\ConfigurationException;
use Freshsauce\Model\Internal\SchemaReader;
use Freshsauce\Model\Model;

final class ModelGenerator
{
    private const array FINDERS = [
        'findBy' => 'list<static>',
        'findOneBy' => 'static|null',
        'firstBy' => 'static|null',
        'lastBy' => 'static|null',
        'countBy' => 'int',
    ];

    /** @return array{string, string} */
    private static function classParts(string $class): array
    {
        $parts = explode('\\', ltrim($class, '\\'));
        foreach ($parts as $part) {
            self::validateIdentifier($part);
        }
        $name = array_pop($parts);
        if (!class_exists(\PhpToken::class)) {
            throw new ConfigurationException('Model generation needs the PHP tokenizer extension.');
        }
        if (in_array(strtolower($name), ['int', 'float', 'bool', 'string', 'true', 'false', 'null', 'void',
            'iterable', 'object', 'mixed', 'never', 'self', 'parent'], true)) {
            throw new ConfigurationException("Reserved class name [$name].");
        }
        $namespace = $parts === [] ? '' : 'namespace ' . implode('\\', $parts) . ";\n\n";
        try {
            \PhpToken::tokenize("<?php {$namespace}class $name {}", TOKEN_PARSE);
        } catch (\ParseError $error) {
            throw new ConfigurationException("Invalid class name [$name].", 0, $error);
        }
        return [$namespace, $name];
    }

    /** Generate a base class without reading or modifying the consumer's PHP files. */
    public function generate(\PDO $db, string $table, string $class): string
    {
        [$namespace, $name] = self::classParts($class);
        $tables = explode('.', $table);
        if (count($tables) > ($db->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'pgsql' ? 2 : 1)) {
            throw new ConfigurationException("Unsupported table qualification [$table].");
        }
        foreach ($tables as $part) {
            self::validateIdentifier($part);
        }

        $columns = SchemaReader::columns($db, $table);
        $keys = array_filter($columns, static fn (array $column): bool => $column['primary']);
        if (count($keys) !== 1) {
            throw new ConfigurationException("Table [$table] must have exactly one primary key column.");
        }
        $key = array_values($keys)[0]['name'];
        $properties = $methods = $casts = [];
        $fields = $suffixes = [];
        $model = new \ReflectionClass(Model::class);
        foreach ($columns as $column) {
            $field = $column['name'];
            self::validateIdentifier($field);
            // Runtime resolution checks case-insensitive names before trying snake_case.
            $lookup = strtolower($field);
            if (isset($fields[$lookup])) {
                throw new ConfigurationException("Ambiguous column names [$fields[$lookup]] and [$field].");
            }
            $fields[$lookup] = $field;
            if ($model->hasProperty($field) && !$model->getProperty($field)->isPrivate()) {
                throw new ConfigurationException("Column [$field] conflicts with an inherited model property.");
            }
            [$type, $cast] = self::mapping($column['type']);
            // A new model can omit even a NOT NULL column until the first insert.
            $propertyType = $type === 'mixed' ? 'mixed' : $type . '|null';
            $properties[] = " * @property $propertyType \$$field";
            if ($cast !== null) {
                $casts[] = "#[\\Freshsauce\\Model\\CastColumn('$field', \\Freshsauce\\Model\\Cast::{$cast->name})]";
            }
            // The ORM resolves StudlyCase to snake_case. Preserve other spellings verbatim.
            $suffix = preg_match('/^[a-z][a-z0-9]*(_[a-z][a-z0-9]*)*$/D', $field) === 1
                ? str_replace('_', '', ucwords($field, '_'))
                : ucfirst($field);
            $index = strtolower($suffix);
            if (isset($suffixes[$index])) {
                throw new ConfigurationException("Ambiguous dynamic finder for [$field].");
            }
            $suffixes[$index] = true;
            if ($type === 'mixed') {
                continue;
            }
            $arguments = "$type|list<$type> \$match";
            foreach (self::FINDERS as $prefix => $result) {
                $finder = $prefix . $suffix;
                if ($model->hasMethod($finder)) {
                    throw new ConfigurationException("Finder [$finder] conflicts with an inherited model method.");
                }
                $methods[] = " * @method static $result $finder($arguments)";
            }
        }

        $doc = implode("\n", [...$properties, ...$methods]);
        $attributes = $casts === [] ? '' : implode("\n", $casts) . "\n";
        return <<<PHP
            <?php

            declare(strict_types=1);

            {$namespace}/**
             * Generated by model-generate. Put custom behaviour in a subclass.
             *
            $doc
             */
            {$attributes}abstract class $name extends \\Freshsauce\\Model\\Model
            {
                protected static \$_tableName = '$table';
                protected static \$_primary_column_name = '$key';
            }

            PHP;
    }

    private static function validateIdentifier(string $name): void
    {
        if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $name) !== 1) {
            throw new ConfigurationException("Unsupported identifier [$name].");
        }
    }

    /** @return array{string, Cast|null} */
    private static function mapping(string $type): array
    {
        $base = preg_replace('/\\([0-9, ]+\\)/', '', $type);
        return match ($base) {
            'smallint', 'integer', 'int', 'mediumint', 'tinyint', 'int unsigned', 'smallint unsigned',
            'mediumint unsigned', 'tinyint unsigned' => ['int', Cast::Integer],
            'boolean', 'bool' => ['bool', Cast::Boolean],
            'real', 'float', 'double', 'double precision' => ['float', Cast::Float],
            'text', 'varchar', 'character varying', 'char', 'character', 'longtext', 'mediumtext',
            'tinytext', 'uuid', 'bigint', 'bigint unsigned', 'date', 'datetime', 'timestamp',
            'timestamp without time zone', 'timestamp with time zone' => ['string', Cast::String],
            default => ['mixed', null],
        };
    }
}
