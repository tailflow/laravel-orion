<?php

declare(strict_types=1);

namespace Orion\Tests\Unit\Stubs;

use Orion\Tests\Fixtures\App\Models\Post;

class PostsControllerStub extends BaseApiControllerStub
{
    public function model(): string
    {
        return Post::class;
    }
}
