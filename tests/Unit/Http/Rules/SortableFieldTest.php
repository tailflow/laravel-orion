<?php

declare(strict_types=1);

namespace Orion\Tests\Unit\Http\Rules;

use Orion\Drivers\Standard\RelationsResolver;
use Orion\Http\Rules\SortableField;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Models\PostMeta;
use Orion\Tests\Fixtures\App\Models\User;
use Orion\Tests\Unit\TestCase;

class SortableFieldTest extends TestCase
{
    /** @test */
    public function model_field(): void
    {
        $rule = new SortableField(Post::class, new RelationsResolver([], []));
        $this->assertTrue($rule->passes('', 'title'));
    }

    /** @test */
    public function to_one_relation_field(): void
    {
        $rule = new SortableField(PostMeta::class, new RelationsResolver([], []));
        $this->assertTrue($rule->passes('', 'post.title'));
        $this->assertTrue($rule->passes('', 'post.user.name'));
    }

    /** @test */
    public function to_many_relation_field(): void
    {
        $rule = new SortableField(User::class, new RelationsResolver([], []));
        $this->assertFalse($rule->passes('', 'posts.title'));
        $this->assertFalse($rule->passes('', 'roles.name'));
    }

    /** @test */
    public function nested_field_behind_to_many_relation(): void
    {
        $rule = new SortableField(User::class, new RelationsResolver([], []));
        $this->assertFalse($rule->passes('', 'posts.user.name'));
    }
}
