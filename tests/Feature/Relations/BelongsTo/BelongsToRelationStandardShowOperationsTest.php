<?php

declare(strict_types=1);

namespace Orion\Tests\Feature\Relations\BelongsTo;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Orion\Tests\Feature\TestCase;
use Orion\Tests\Fixtures\App\Drivers\TwoRouteParameterKeyResolver;
use Orion\Tests\Fixtures\App\Http\Resources\SampleResource;
use Orion\Tests\Fixtures\App\Models\Category;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Models\User;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;
use Orion\Tests\Fixtures\App\Policies\RedPolicy;

class BelongsToRelationStandardShowOperationsTest extends TestCase
{
    /** @test */
    public function getting_a_single_relation_resource_without_parent_authorization(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        Gate::policy(User::class, RedPolicy::class);

        $response = $this->get("/api/posts/{$post->id}/user");

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function getting_a_single_relation_resource_when_authorized(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        Gate::policy(User::class, GreenPolicy::class);

        $response = $this->get("/api/posts/{$post->id}/user");

        $this->assertResourceShown($response, $user);
    }

    /** @test */
    public function getting_a_single_trashed_relation_resource_when_with_trashed_query_parameter_is_missing(): void
    {
        $trashedCategory = factory(Category::class)->state('trashed')->create();
        $post = factory(Post::class)->create(['category_id' => $trashedCategory->id]);

        Gate::policy(Category::class, GreenPolicy::class);

        $response = $this->get("/api/posts/{$post->id}/category");

        $response->assertNotFound();
    }

    /** @test */
    public function getting_a_single_trashed_relation_resource_when_with_trashed_query_parameter_is_present(): void
    {
        $trashedCategory = factory(Category::class)->state('trashed')->create();
        $post = factory(Post::class)->create(['category_id' => $trashedCategory->id]);

        Gate::policy(Category::class, GreenPolicy::class);

        $response = $this->get("/api/posts/{$post->id}/category?with_trashed=true");

        $this->assertResourceShown($response, $trashedCategory);
    }

    /** @test */
    public function getting_a_single_transformed_relation_resource(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        $this->useResource(User::class, SampleResource::class);

        Gate::policy(User::class, GreenPolicy::class);

        $response = $this->get("/api/posts/{$post->id}/user");

        $this->assertResourceShown($response, $user, ['test-field-from-resource' => 'test-value']);
    }

    /** @test */
    public function getting_a_single_relation_resource_with_included_relation(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        Gate::policy(User::class, GreenPolicy::class);

        $response = $this->get("/api/posts/{$post->id}/user?include=posts");

        $this->assertResourceShown($response, $user->fresh('posts')->toArray());
    }

    /** @test */
    public function getting_a_single_relation_resource_with_aggregate(): void
    {
        if ((float) app()->version() < 8.0) {
            $this->markTestSkipped('Unsupported framework version');
        }

        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        Gate::policy(User::class, GreenPolicy::class);

        $response = $this->get("/api/posts/{$post->id}/user?with_count=posts");

        $this->assertResourceShown($response, $user->fresh()->loadCount('posts')->toArray());
    }

    /** @test */
    public function getting_a_single_relation_resource_with_multiple_route_parameters(): void
    {
        $this->useKeyResolver(TwoRouteParameterKeyResolver::class);

        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        Gate::policy(User::class, GreenPolicy::class);

        $response = $this->get("/api/v1/posts/{$post->id}/user");

        $this->assertResourceShown($response, $user);
    }

    /** @test */
    public function getting_a_single_relation_resource_with_multiple_route_parameters_fails_with_default_key_resolver(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $this->withoutExceptionHandling();
            $this->expectException(QueryException::class);
        }

        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        Gate::policy(User::class, GreenPolicy::class);

        $response = $this->get("/api/v1/posts/{$post->id}/user");

        $response->assertNotFound();
    }
}
