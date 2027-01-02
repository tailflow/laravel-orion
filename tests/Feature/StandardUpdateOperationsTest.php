<?php

declare(strict_types=1);

namespace Orion\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Orion\Contracts\ComponentsResolver;
use Orion\Repositories\Repository;
use Orion\Tests\Fixtures\App\Drivers\TwoRouteParameterKeyResolver;
use Orion\Tests\Fixtures\App\Http\Controllers\PostsController;
use Orion\Tests\Fixtures\App\Http\Requests\PostRequest;
use Orion\Tests\Fixtures\App\Http\Resources\SampleResource;
use Orion\Tests\Fixtures\App\Models\AccessKey;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Models\User;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;
use Orion\Tests\Fixtures\App\Policies\RedPolicy;

class StandardUpdateOperationsTest extends TestCase
{
    /** @test */
    public function updating_a_single_resource_without_authorization(): void
    {
        $post = factory(Post::class)->create();
        $payload = ['title' => 'test post title updated'];

        Gate::policy(Post::class, RedPolicy::class);

        $response = $this->patch("/api/posts/{$post->id}", $payload);

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function updating_a_single_resource_when_authorized(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);
        $payload = ['title' => 'test post title updated'];

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch("/api/posts/{$post->id}", $payload);

        $this->assertResourceUpdated(
            $response,
            Post::class,
            $post->toArray(),
            $payload
        );
    }

    /** @test */
    public function updating_a_single_resource_with_custom_key(): void
    {
        $accessKey = factory(AccessKey::class)->create();
        $payload = ['name' => 'test access key name updated'];

        Gate::policy(AccessKey::class, GreenPolicy::class);

        $response = $this->patch("/api/access_keys/{$accessKey->key}", $payload);

        $this->assertResourceUpdated(
            $response,
            AccessKey::class,
            $accessKey->toArray(),
            $payload
        );
    }

    /** @test */
    public function updating_a_single_resource_with_only_fillable_fields(): void
    {
        $post = factory(Post::class)->create();
        $payload = ['title' => 'test post title updated', 'tracking_id' => 'test tracking id'];

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch("/api/posts/{$post->id}", $payload);

        $this->assertResourceUpdated(
            $response,
            Post::class,
            $post->toArray(),
            ['title' => 'test post title updated']
        );
        $this->assertDatabaseMissing('posts', ['tracking_id' => 'test tracking id']);
        $response->assertJsonMissing(['tracking_id' => 'test tracking id']);
    }

    /** @test */
    public function updating_a_single_resource_when_validation_fails(): void
    {
        $post = factory(Post::class)->create();
        $payload = ['body' => 'test post body updated'];

        $this->useRequest(Post::class, PostRequest::class);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch("/api/posts/{$post->id}", $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors' => ['title']]);
        $this->assertDatabaseMissing('posts', ['body' => 'test post body updated']);
    }

    /** @test */
    public function transforming_a_single_updated_resource(): void
    {
        $post = factory(Post::class)->create();
        $payload = ['title' => 'test post title updated'];

        $this->useResource(Post::class, SampleResource::class);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch("/api/posts/{$post->id}", $payload);

        $this->assertResourceUpdated(
            $response,
            Post::class,
            $post->toArray(),
            $payload,
            ['test-field-from-resource' => 'test-value']
        );
    }

    /** @test */
    public function updating_a_single_resource_and_getting_included_relation(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);
        $payload = ['title' => 'test post title updated'];

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->withAuth($user)->patch("/api/posts/{$post->id}?include=user", $payload);

        $this->assertResourceUpdated(
            $response,
            Post::class,
            $post->toArray(),
            $payload,
            ['user' => $user->fresh()->toArray()]
        );
    }

    /** @test */
    public function updating_a_single_resource_with_multiple_route_parameters(): void
    {
        $this->useKeyResolver(TwoRouteParameterKeyResolver::class);

        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);
        $payload = ['title' => 'test post title updated'];

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch("/api/v1/posts/$post->id", $payload);

        $this->assertResourceUpdated(
            $response,
            Post::class,
            $post->toArray(),
            $payload
        );
    }

    /** @test */
    public function updating_a_single_resource_with_multiple_route_parameters_fails_with_default_key_resolver(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $this->withoutExceptionHandling();
            $this->expectException(QueryException::class);
        }

        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);
        $payload = ['title' => 'test post title updated'];

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch("/api/v1/posts/$post->id", $payload);

        $response->assertNotFound();
    }

    /** @test */
    public function updating_a_single_resource_calls_repository_hooks_in_order(): void
    {
        $post = factory(Post::class)->create();

        $repository = $this->usePostRepository();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch("/api/posts/{$post->id}", ['title' => 'test post title', 'body' => 'test post body']);

        $response->assertOk();
        $this->assertSame(
            [
                'update',
                'beforeUpdate',
                'beforeSave',
                'performUpdate',
                'afterSave',
                'afterUpdate',
            ],
            $repository->calledMethods
        );
    }

    /** @test */
    public function updating_a_single_resource_keeps_changes_in_repository_after_hook(): void
    {
        $post = factory(Post::class)->create(['title' => 'test post title']);

        $repository = new class extends Repository {
            public bool $titleWasChanged = false;

            public function afterUpdate(Model $entity): static
            {
                $this->titleWasChanged = $entity->wasChanged('title');

                return $this;
            }
        };
        $this->app->instance(Repository::class, $repository);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch("/api/posts/{$post->id}", ['title' => 'test post title updated']);

        $response->assertOk();
        $this->assertTrue($repository->titleWasChanged);
    }

    /** @test */
    public function updating_multiple_resources_calls_repository_hooks_in_order_for_each_resource(): void
    {
        $posts = factory(Post::class)->times(2)->create();

        $repository = $this->usePostRepository();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch('/api/posts/batch', [
            'resources' => [
                $posts[0]->id => ['title' => 'test post title', 'body' => 'test post body'],
                $posts[1]->id => ['title' => 'test post title', 'body' => 'test post body'],
            ],
        ]);

        $response->assertOk();
        $this->assertSame(
            [
                'update',
                'beforeUpdate',
                'beforeSave',
                'performUpdate',
                'afterSave',
                'afterUpdate',
                'update',
                'beforeUpdate',
                'beforeSave',
                'performUpdate',
                'afterSave',
                'afterUpdate',
            ],
            $repository->calledMethods
        );
    }

    /** @test */
    public function updating_multiple_resources_if_hook_returns_response(): void
    {
        $post = factory(Post::class)->create();
        $payload = ['resources' => [$post->id => ['title' => 'test post title updated']]];

        Gate::policy(Post::class, GreenPolicy::class);

        app()->bind(
            PostsController::class,
            function () {
                $controllerMock = Mockery::mock(PostsController::class.'[beforeUpdate]')
                    ->shouldAllowMockingProtectedMethods();
                $controllerMock->shouldReceive('beforeUpdate')->once()->andReturn(response()->json([], 403));

                return $controllerMock;
            }
        );

        $response = $this->patch('/api/posts/batch', $payload);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('posts', ['title' => 'test post title updated']);
    }
}
