<?php

declare(strict_types=1);

namespace Orion\Specs\Managers;

use Illuminate\Database\Eloquent\Model;
use Orion\ValueObjects\Specs\Schema\Properties\AnySchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\ArraySchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\BinarySchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\BooleanSchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\DateSchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\DateTimeSchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\IntegerSchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\NumberSchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\ObjectSchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\StringSchemaProperty;

class SchemaManager
{
    public function getSchemaColumns(Model $resourceModel): array
    {
        return $resourceModel->getConnection()->getSchemaBuilder()->getColumns($resourceModel->getTable());
    }

    /**
     * @param array $column
     * @param Model $resourceModel
     * @return string
     */
    public function resolveSchemaPropertyClass(array $column, Model $resourceModel): string
    {
        if (in_array($column['name'], $resourceModel->getDates(), true)) {
            return DateTimeSchemaProperty::class;
        }

        switch ($column['type']) {
            case preg_match('/^(enum|set)\(/', $column['type']) === 1:
                return StringSchemaProperty::class;
            case stripos($column['type'], 'point') !== false:
                return AnySchemaProperty::class;
            case 'tinyint(1)':
            case strpos($column['type'], 'bool') !== false:
                return BooleanSchemaProperty::class;
            case strpos($column['type'], 'int') !== false:
            case strpos($column['type'], 'year') !== false:
                return IntegerSchemaProperty::class;
            case preg_match('/^(float|double|real|decimal|numeric)/', $column['type']) === 1:
                return NumberSchemaProperty::class;
            case strpos($column['type'], 'datetime') !== false:
            case strpos($column['type'], 'timestamp') !== false:
                return DateTimeSchemaProperty::class;
            case strpos($column['type'], 'char') !== false:
            case strpos($column['type'], 'time') !== false:
            case strpos($column['type'], 'text') !== false:
            case 'string':
            case 'guid':
            case 'uuid':
            case 'inet':
            case 'macaddr':
                return StringSchemaProperty::class;
            case 'date':
            case 'date_immutable':
                return DateSchemaProperty::class;
            case 'array':
                return ArraySchemaProperty::class;
            case strpos($column['type'], 'json') !== false:
                return ObjectSchemaProperty::class;
            case strpos($column['type'], 'binary') !== false:
            case strpos($column['type'], 'blob') !== false:
            case 'bytea':
                return BinarySchemaProperty::class;
            default:
                return AnySchemaProperty::class;
        }
    }
}
