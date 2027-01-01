<?php

declare(strict_types=1);

namespace Orion\Tests\Unit\Drivers\Standard;

use Orion\Drivers\Standard\AppendsResolver;
use Orion\Http\Requests\Request;
use Orion\Tests\Unit\TestCase;

class AppendsResolverTest extends TestCase
{
    /** @test */
    public function resolving_always_appended_attributes(): void
    {
        $appendsResolver = new AppendsResolver(['excerpt'], ['slug']);

        self::assertSame(['excerpt'], $appendsResolver->requestedAppends(new Request()));
    }

    /** @test */
    public function resolving_requested_appends(): void
    {
        $appendsResolver = new AppendsResolver(['excerpt'], ['slug', 'reading_time']);

        self::assertSame(
            ['excerpt', 'slug'],
            $appendsResolver->requestedAppends(new Request(['append' => 'slug,excerpt,not_whitelisted']))
        );
    }

    /** @test */
    public function resolving_empty_requested_appends(): void
    {
        $appendsResolver = new AppendsResolver(['excerpt'], ['slug']);

        self::assertSame(['excerpt'], $appendsResolver->requestedAppends(new Request(['append' => null])));
    }
}
