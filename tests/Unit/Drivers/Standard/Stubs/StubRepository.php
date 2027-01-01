<?php

declare(strict_types=1);

namespace Orion\Tests\Unit\Drivers\Standard\Stubs;

use Orion\Repositories\BaseRepository;
use Orion\Tests\Fixtures\App\Models\Post;

class StubRepository extends BaseRepository
{
    public function model(): string
    {
        return Post::class;
    }
}
