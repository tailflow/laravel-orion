<?php

namespace Orion\Tests\Unit\Drivers\Standard\Stubs;

use LogicException;
use Orion\Tests\Fixtures\App\Models\Post;

class StubModel extends Post
{
    public static function removeAllFromSearch()
    {
        throw new LogicException('Static model methods must not be called.');
    }
}
