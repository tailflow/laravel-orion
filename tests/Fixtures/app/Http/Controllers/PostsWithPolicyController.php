<?php

declare(strict_types=1);

namespace Orion\Tests\Fixtures\App\Http\Controllers;

use Orion\Http\Controllers\Controller;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;

class PostsWithPolicyController extends Controller
{
    protected ?string $policy = GreenPolicy::class;

    public function model(): string
    {
        return Post::class;
    }
}
