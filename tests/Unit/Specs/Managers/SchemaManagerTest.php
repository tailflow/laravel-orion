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
    public function resolving_number_property_for_decimal_column_with_precision(): void
    {
        $this->assertSame(
            NumberSchemaProperty::class,
            (new SchemaManager())->resolveSchemaPropertyClass(['name' => 'example', 'type' => 'decimal(8,2)'], new Post())
        );
    }

    /** @test */
    public function resolving_boolean_property_for_tinyint_column_with_one_digit(): void
    {
        $this->assertSame(
            BooleanSchemaProperty::class,
            (new SchemaManager())->resolveSchemaPropertyClass(['name' => 'example', 'type' => 'tinyint(1)'], new Post())
        );
    }

    /** @test */
    public function resolving_integer_property_for_tinyint_column_with_several_digits(): void
    {
        $this->assertSame(
            IntegerSchemaProperty::class,
            (new SchemaManager())->resolveSchemaPropertyClass(['name' => 'example', 'type' => 'tinyint(4)'], new Post())
        );
    }

    /** @test */
    public function resolving_date_time_property_for_timestamp_column_with_precision(): void
    {
        $this->assertSame(
            DateTimeSchemaProperty::class,
            (new SchemaManager())->resolveSchemaPropertyClass(['name' => 'example', 'type' => 'timestamp(0) without time zone'], new Post())
        );
    }

    /** @test */
    public function resolving_string_property_for_enum_column(): void
    {
        $this->assertSame(
            StringSchemaProperty::class,
            (new SchemaManager())->resolveSchemaPropertyClass(['name' => 'example', 'type' => "enum('print','double')"], new Post())
        );
    }

    /** @test */
    public function resolving_binary_property_for_binary_column_with_length(): void
    {
        $this->assertSame(
            BinarySchemaProperty::class,
            (new SchemaManager())->resolveSchemaPropertyClass(['name' => 'example', 'type' => 'binary(16)'], new Post())
        );
    }

    /** @test */
    public function resolving_any_property_for_spatial_column(): void
    {
        $this->assertSame(
            AnySchemaProperty::class,
            (new SchemaManager())->resolveSchemaPropertyClass(['name' => 'example', 'type' => 'geometry(Point,4326)'], new Post())
        );
    }
}
