<?php

namespace Orion\Tests\Fixtures\App\Http\Controllers;

use Orion\Http\Controllers\Controller;
use Orion\Tests\Fixtures\App\Models\User;

class UsersWithSortablePostsController extends Controller
{
    protected $model = User::class;

    public function sortableBy(): array
    {
        return ['posts.title'];
    }
}
