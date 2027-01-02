<?php

declare(strict_types=1);

namespace Orion\Tests\Fixtures\App\Http\Controllers;

use Orion\Http\Controllers\Controller;
use Orion\Tests\Fixtures\App\Models\User;

class UsersWithSortablePostsController extends Controller
{
    public function model(): string
    {
        return User::class;
    }

    public function sortableBy(): array
    {
        return ['posts.title'];
    }
}
