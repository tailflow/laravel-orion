<?php

declare(strict_types=1);

namespace Orion\Tests\Unit\Specs\Managers;

use Illuminate\Support\Facades\DB;
use Orion\Specs\Managers\SchemaManager;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Unit\TestCase;
use Orion\ValueObjects\Specs\Schema\Properties\AnySchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\BinarySchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\BooleanSchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\DateSchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\DateTimeSchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\IntegerSchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\NumberSchemaProperty;
use Orion\ValueObjects\Specs\Schema\Properties\StringSchemaProperty;

class SchemaManagerTest extends TestCase
{
    /** @test */
    public function getting_schema_columns_of_a_table_with_a_prefix(): void
    {
        DB::connection()->setTablePrefix('po');

        $columns = (new SchemaManager())->getSchemaColumns((new Post())->setTable('sts'));

        $this->assertContains('title', array_column($columns, 'name'));
    }

    /** @test */
    public function resolving_property_classes_for_native_column_types(): void
    {
        $propertyClasses = [
            'float' => NumberSchemaProperty::class,
            'double' => NumberSchemaProperty::class,
            'double precision' => NumberSchemaProperty::class,
            'real' => NumberSchemaProperty::class,
            'decimal(8,2)' => NumberSchemaProperty::class,
            'numeric(8,2)' => NumberSchemaProperty::class,
            'tinyint(1)' => BooleanSchemaProperty::class,
            'tinyint(4)' => IntegerSchemaProperty::class,
            'tinyint' => IntegerSchemaProperty::class,
            'datetime' => DateTimeSchemaProperty::class,
            'timestamp' => DateTimeSchemaProperty::class,
            'timestamp(0) without time zone' => DateTimeSchemaProperty::class,
            'time(0) without time zone' => StringSchemaProperty::class,
            'date' => DateSchemaProperty::class,
            'point' => AnySchemaProperty::class,
            'geometry(Point,4326)' => AnySchemaProperty::class,
            'year(4)' => IntegerSchemaProperty::class,
            'longtext' => StringSchemaProperty::class,
            "enum('print','double')" => StringSchemaProperty::class,
            "set('print','double')" => StringSchemaProperty::class,
            'uuid' => StringSchemaProperty::class,
            'inet' => StringSchemaProperty::class,
            'macaddr' => StringSchemaProperty::class,
            'bytea' => BinarySchemaProperty::class,
            'binary(16)' => BinarySchemaProperty::class,
            'longblob' => BinarySchemaProperty::class,
        ];

        foreach ($propertyClasses as $type => $propertyClass) {
            $this->assertSame(
                $propertyClass,
                (new SchemaManager())->resolveSchemaPropertyClass(['name' => 'example', 'type' => $type], new Post()),
                $type
            );
        }
    }
}
