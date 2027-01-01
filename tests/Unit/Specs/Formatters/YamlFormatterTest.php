<?php

declare(strict_types=1);

namespace Orion\Tests\Unit\Specs\Formatters;

use Orion\Specs\Formatters\YamlFormatter;
use Orion\Tests\Unit\TestCase;
use Orion\ValueObjects\Specs\Schema\Properties\AnySchemaProperty;
use Symfony\Component\Yaml\Yaml;

class YamlFormatterTest extends TestCase
{
    /** @test */
    public function formatting_a_property_without_a_type_as_an_empty_map(): void
    {
        $specs = (new YamlFormatter())->format(['location' => (new AnySchemaProperty())->toArray()]);

        $this->assertEquals(
            (object) ['location' => (object) []],
            Yaml::parse($specs, Yaml::PARSE_OBJECT_FOR_MAP | Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE)
        );
    }
}
