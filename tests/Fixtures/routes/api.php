<?php

use Illuminate\Support\Facades\Route;
use Orion\Facades\Orion;
use Orion\Tests\Fixtures\App\Http\Controllers\AccessKeyAccessKeyScopesController;
use Orion\Tests\Fixtures\App\Http\Controllers\AccessKeysController;
use Orion\Tests\Fixtures\App\Http\Controllers\CommentsController;
use Orion\Tests\Fixtures\App\Http\Controllers\CompanyTeamsController;
use Orion\Tests\Fixtures\App\Http\Controllers\CompanyTeamsWithPolicyController;
use Orion\Tests\Fixtures\App\Http\Controllers\PostsBeforeFilterAppliedController;
use Orion\Tests\Fixtures\App\Http\Controllers\PostCategoryController;
use Orion\Tests\Fixtures\App\Http\Controllers\PostPostImageController;
use Orion\Tests\Fixtures\App\Http\Controllers\PostPostMetaController;
use Orion\Tests\Fixtures\App\Http\Controllers\PostsController;
use Orion\Tests\Fixtures\App\Http\Controllers\PostsWithAppendsController;
use Orion\Tests\Fixtures\App\Http\Controllers\PostsWithPolicyController;
use Orion\Tests\Fixtures\App\Http\Controllers\PostsWithWildcardsController;
use Orion\Tests\Fixtures\App\Http\Controllers\PostUserController;
use Orion\Tests\Fixtures\App\Http\Controllers\TeamsController;
use Orion\Tests\Fixtures\App\Http\Controllers\UserNotificationsController;
use Orion\Tests\Fixtures\App\Http\Controllers\UserPostsController;
use Orion\Tests\Fixtures\App\Http\Controllers\UserPostsWithAppendsController;
use Orion\Tests\Fixtures\App\Http\Controllers\UserRolesController;
use Orion\Tests\Fixtures\App\Http\Controllers\UsersController;
use Orion\Tests\Fixtures\App\Http\Controllers\UsersWithSortablePostsController;

Route::group(['as' => 'api.', 'prefix' => 'api'], function () {
    Orion::resource('teams', TeamsController::class);
    Orion::resource('posts', PostsController::class)->withSoftDeletes();
    Orion::resource('access_keys', AccessKeysController::class)->withSoftDeletes();
    Orion::resource('users', UsersController::class);
    Orion::resource('users_with_sortable_posts', UsersWithSortablePostsController::class);
    Orion::resource('comments', CommentsController::class);
    Orion::resource('posts_before_filter', PostsBeforeFilterAppliedController::class);
    Orion::resource('posts_with_appends', PostsWithAppendsController::class);
    Orion::resource('posts_with_policy', PostsWithPolicyController::class);
    Orion::resource('posts_with_wildcards', PostsWithWildcardsController::class);

    Orion::belongsToResource('posts', 'user', PostUserController::class);
    Orion::belongsToResource('posts', 'category', PostCategoryController::class)->withSoftDeletes();
    Orion::hasOneResource('posts', 'meta', PostPostMetaController::class);
    Orion::hasOneResource('posts', 'image', PostPostImageController::class)->withSoftDeletes();
    Orion::hasManyResource('companies', 'teams', CompanyTeamsController::class);
    Orion::hasManyResource('companies_with_policy', 'teams', CompanyTeamsWithPolicyController::class);
    Orion::hasManyResource('users', 'posts', UserPostsController::class)->withSoftDeletes();
    Orion::hasManyResource('users', 'posts_with_appends', UserPostsWithAppendsController::class);
    Orion::hasManyResource('access_keys', 'scopes', AccessKeyAccessKeyScopesController::class)->withSoftDeletes();
    Orion::belongsToManyResource('users', 'roles', UserRolesController::class);
    Orion::belongsToManyResource('users', 'notifications', UserNotificationsController::class)->withSoftDeletes();

    Route::group(['prefix' => '{apiVersion}'], function () {
        Orion::resource('posts', PostsController::class)->withSoftDeletes();

        Orion::belongsToResource('posts', 'user', PostUserController::class);
        Orion::belongsToResource('posts', 'category', PostCategoryController::class)->withSoftDeletes();

        Orion::hasManyResource('companies', 'teams', CompanyTeamsController::class);

        Orion::belongsToManyResource('users', 'roles', UserRolesController::class);
    });
});
