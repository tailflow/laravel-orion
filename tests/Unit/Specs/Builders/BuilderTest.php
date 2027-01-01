<?php

declare(strict_types=1);

namespace Orion\Tests\Unit\Specs\Builders;

use Orion\Specs\Builders\Builder;
use Orion\Tests\Unit\TestCase;

class BuilderTest extends TestCase
{
    /** @test */
    public function building_specs_for_standard_and_relation_resources(): void
    {
        $paths = app()->make(Builder::class)->build()['paths'];

        $this->assertSame('Get a list of users', $paths['/api/users']['get']['summary']);
        $this->assertSame(
            'Associate post with user',
            $paths['/api/users/{user}/posts/associate']['post']['summary']
        );
        $this->assertSame(
            'Dissociate post from user',
            $paths['/api/users/{user}/posts/{post}/dissociate']['delete']['summary']
        );
    }
}
