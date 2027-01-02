<?php

namespace Orion\Tests\Unit\Drivers\Standard\Stubs;

use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Models\PostMeta;
use Orion\Tests\Fixtures\App\Models\User;

class StubPostMeta extends PostMeta
{
    protected $table = 'post_metas';

    /**
     * @return HasOneThrough
     */
    public function user()
    {
        return $this->hasOneThrough(User::class, Post::class, 'id', 'id', 'post_id', 'user_id');
    }

    /**
     * @return HasManyThrough
     */
    public function users()
    {
        return $this->hasManyThrough(User::class, Post::class, 'id', 'id', 'post_id', 'user_id');
    }
}
