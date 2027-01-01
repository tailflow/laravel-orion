<?php

declare(strict_types=1);

namespace Orion\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Orion\Repositories\Repository;
use Orion\Tests\Fixtures\App\Drivers\TwoRouteParameterKeyResolver;
use Orion\Tests\Fixtures\App\Http\Controllers\PostsController;
use Orion\Tests\Fixtures\App\Http\Resources\SampleResource;
use Orion\Tests\Fixtures\App\Models\AccessKey;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Models\Team;
use Orion\Tests\Fixtures\App\Models\User;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;
use Orion\Tests\Fixtures\App\Policies\RedPolicy;

class StandardDeleteOperationsTest extends TestCase
{
    /** @test */
    public function trashing_a_single_soft_deletable_resource_without_authorization(): void
    {
        $post = factory(Post::class)->create();

        Gate::policy(Post::class, RedPolicy::class);

        $response = $this->delete("/api/posts/{$post->id}");

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function deleting_a_single_resource_without_authorization(): void
    {
        $team = factory(Team::class)->create();

        Gate::policy(Team::class, RedPolicy::class);

        $response = $this->delete("/api/teams/{$team->id}");

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function force_deleting_a_single_resource_without_authorization(): void
    {
        $trashedPost = factory(Post::class)->state('trashed')->create();

        Gate::policy(Post::class, RedPolicy::class);

        $response = $this->delete("/api/posts/{$trashedPost->id}?force=true");

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function trashing_a_single_soft_deletable_resource_when_authorized(): void
    {
        $post = factory(Post::class)->create(['user_id' => factory(User::class)->create()->id]);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/posts/{$post->id}");

        $this->assertResourceTrashed($response, $post);
    }

    /** @test */
    public function trashing_a_single_soft_deletable_resource_when_authorized_with_force_set_to_false(): void
    {
        $post = factory(Post::class)->create(['user_id' => factory(User::class)->create()->id]);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/posts/{$post->id}?force=false");

        $this->assertResourceTrashed($response, $post);
    }

    /** @test */
    public function trashing_a_single_soft_deletable_resource_with_custom_key(): void
    {
        $accessKey = factory(AccessKey::class)->create();

        Gate::policy(AccessKey::class, GreenPolicy::class);

        $response = $this->delete("/api/access_keys/{$accessKey->key}");

        $this->assertResourceTrashed($response, $accessKey);
    }

    /** @test */
    public function deleting_a_single_resource_when_authorized(): void
    {
        $team = factory(Team::class)->create()->fresh();

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->delete("/api/teams/{$team->id}");

        $this->assertResourceDeleted($response, $team);
    }

    /** @test */
    public function force_deleting_a_single_trashed_resource_when_authorized(): void
    {
        $user = factory(User::class)->create();
        $trashedPost = factory(Post::class)->state('trashed')->create(['user_id' => $user->id])->fresh();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/posts/{$trashedPost->id}?force=true");

        $this->assertResourceDeleted($response, $trashedPost);
    }

    /** @test */
    public function deleting_a_single_trashed_resource_without_trashed_query_parameter(): void
    {
        $trashedPost = factory(Post::class)->state('trashed')->create();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/posts/{$trashedPost->id}");

        $response->assertNotFound();
        $response->assertJsonStructure(['message']);
        $this->assertDatabaseHas('posts', $trashedPost->getAttributes());
    }

    /** @test */
    public function deleting_a_single_trashed_resource_with_trashed_query_parameter(): void
    {
        $trashedPost = factory(Post::class)->state('trashed')->create();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/posts/{$trashedPost->id}?with_trashed=true");

        $response->assertNotFound();
        $response->assertJsonStructure(['message']);
        $this->assertDatabaseHas('posts', $trashedPost->getAttributes());
    }

    /** @test */
    public function deleting_a_single_trashed_resource_with_force_query_parameter(): void
    {
        $trashedPost = factory(Post::class)->state('trashed')->create()->fresh();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/posts/{$trashedPost->id}?force=true");

        $this->assertResourceDeleted($response, $trashedPost);
    }

    /** @test */
    public function transforming_a_single_deleted_resource(): void
    {
        $post = factory(Post::class)->create()->fresh();

        $this->useResource(Post::class, SampleResource::class);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/posts/{$post->id}?force=true");

        $this->assertResourceDeleted($response, $post, ['test-field-from-resource' => 'test-value']);
    }

    /** @test */
    public function deleting_a_single_resource_and_getting_included_relation(): void
    {
        $user = factory(User::class)->create()->fresh();
        $post = factory(Post::class)->create(['user_id' => $user->id])->fresh();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/posts/{$post->id}?force=true&include=user");

        $this->assertResourceDeleted($response, $post, ['user' => $user->toArray()]);
    }

    /** @test */
    public function deleting_a_single_resource_with_multiple_route_parameters(): void
    {
        $this->useKeyResolver(TwoRouteParameterKeyResolver::class);

        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/v1/posts/$post->id");

        $this->assertResourceTrashed($response, $post);
    }

    /** @test */
    public function deleting_a_single_resource_with_multiple_route_parameters_fails_with_default_key_resolver(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $this->withoutExceptionHandling();
            $this->expectException(QueryException::class);
        }

        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/v1/posts/$post->id");

        $response->assertNotFound();
    }

    /** @test */
    public function trashing_the_remaining_resources_when_the_repository_force_deletes_one_of_multiple_resources(): void
    {
        $forceDeletedPost = factory(Post::class)->create(['title' => 'force deleted']);
        $trashedPost = factory(Post::class)->create();

        $this->app->bind(Repository::class, function () {
            return new class extends Repository {
                public function beforeDestroy(Model $entity, bool &$force): static
                {
                    $force = $force || $entity->title === 'force deleted';

                    return $this;
                }
            };
        });

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete('/api/posts/batch', ['resources' => [$forceDeletedPost->id, $trashedPost->id]]);

        $response->assertOk();
        $this->assertDatabaseMissing('posts', ['id' => $forceDeletedPost->id]);
        $this->assertSoftDeleted('posts', ['id' => $trashedPost->id]);
    }

    /** @test */
    public function deleting_a_single_resource_calls_repository_hooks_in_order(): void
    {
        $post = factory(Post::class)->create();

        $repository = $this->usePostRepository();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/posts/{$post->id}");

        $response->assertOk();
        $this->assertSame(
            [
                'beforeDestroy',
                'performDestroy',
                'afterDestroy',
            ],
            $repository->calledMethods
        );
    }

    /** @test */
    public function deleting_multiple_resources_calls_repository_hooks_in_order_for_each_resource(): void
    {
        $posts = factory(Post::class)->times(2)->create();

        $repository = $this->usePostRepository();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete('/api/posts/batch', ['resources' => $posts->pluck('id')->all()]);

        $response->assertOk();
        $this->assertSame(
            [
                'beforeDestroy',
                'performDestroy',
                'afterDestroy',
                'beforeDestroy',
                'performDestroy',
                'afterDestroy',
            ],
            $repository->calledMethods
        );
    }

    /** @test */
    public function deleting_multiple_resources_if_hook_returns_response(): void
    {
        $post = factory(Post::class)->create();

        Gate::policy(Post::class, GreenPolicy::class);

        app()->bind(
            PostsController::class,
            function () {
                $controllerMock = Mockery::mock(PostsController::class.'[beforeDestroy]')
                    ->shouldAllowMockingProtectedMethods();
                $controllerMock->shouldReceive('beforeDestroy')->once()->andReturn(response()->json([], 403));

                return $controllerMock;
            }
        );

        $response = $this->delete('/api/posts/batch', ['resources' => [$post->id]]);

        $response->assertStatus(403);
        $this->assertDatabaseHas('posts', ['id' => $post->id, 'deleted_at' => null]);
    }
}
