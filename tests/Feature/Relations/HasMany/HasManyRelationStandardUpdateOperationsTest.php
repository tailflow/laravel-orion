<?php

declare(strict_types=1);

namespace Orion\Tests\Feature\Relations\HasMany;

use Illuminate\Support\Facades\Gate;
use Mockery;
use Orion\Tests\Feature\TestCase;
use Orion\Tests\Fixtures\App\Http\Controllers\CompanyTeamsController;
use Orion\Tests\Fixtures\App\Http\Requests\TeamRequest;
use Orion\Tests\Fixtures\App\Http\Resources\SampleResource;
use Orion\Tests\Fixtures\App\Models\AccessKey;
use Orion\Tests\Fixtures\App\Models\AccessKeyScope;
use Orion\Tests\Fixtures\App\Models\Company;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Models\Team;
use Orion\Tests\Fixtures\App\Models\User;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;
use Orion\Tests\Fixtures\App\Policies\RedPolicy;

class HasManyRelationStandardUpdateOperationsTest extends TestCase
{
    /** @test */
    public function updating_a_single_relation_resource_without_authorization(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);
        $payload = ['name' => 'test updated'];

        Gate::policy(Team::class, RedPolicy::class);

        $response = $this->patch("/api/companies/{$company->id}/teams/{$team->id}", $payload);

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function updating_a_single_relation_resource_when_authorized(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);
        $payload = ['name' => 'test updated'];

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->patch("/api/companies/{$company->id}/teams/{$team->id}", $payload);

        $this->assertResourceUpdated(
            $response,
            Team::class,
            $team->toArray(),
            $payload
        );
    }

    /** @test */
    public function updating_a_single_relation_resource_with_custom_key(): void
    {
        $accessKey = factory(AccessKey::class)->create();
        $accessKeyScope = factory(AccessKeyScope::class)->create(['access_key_id' => $accessKey->id]);
        $payload = ['description' => 'test updated'];

        Gate::policy(AccessKeyScope::class, GreenPolicy::class);

        $response = $this->patch("/api/access_keys/{$accessKey->key}/scopes/{$accessKeyScope->scope}", $payload);

        $this->assertResourceUpdated(
            $response,
            AccessKeyScope::class,
            $accessKeyScope->toArray(),
            $payload
        );
    }

    /** @test */
    public function updating_a_single_relation_resource_with_only_fillable_fields(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);
        $payload = ['name' => 'test updated', 'active' => false];

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->patch("/api/companies/{$company->id}/teams/{$team->id}", $payload);

        $this->assertResourceUpdated(
            $response,
            Team::class,
            $team->toArray(),
            ['name' => 'test updated']
        );
        $this->assertDatabaseMissing('teams', ['active' => false]);
        $response->assertJsonMissing(['active' => false]);
    }

    /** @test */
    public function updating_a_single_relation_resource_with_parent_key(): void
    {
        $user = factory(User::class)->create();
        $anotherUser = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);
        $payload = ['title' => 'test updated', 'user_id' => $anotherUser->id];

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch("/api/users/{$user->id}/posts/{$post->id}", $payload);

        $this->assertResourceUpdated(
            $response,
            Post::class,
            $post->toArray(),
            ['title' => 'test updated']
        );
        $this->assertDatabaseMissing('posts', ['user_id' => $anotherUser->id]);
    }

    /** @test */
    public function updating_a_single_relation_resource_when_validation_fails(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);
        $payload = ['name' => 'test updated', 'description' => 5];

        $this->useRequest(Team::class, TeamRequest::class);

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->patch("/api/companies/{$company->id}/teams/{$team->id}", $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors' => ['description']]);
        $this->assertDatabaseMissing('teams', ['description' => 5]);
    }

    /** @test */
    public function transforming_a_single_updated_relation_resource(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);
        $payload = ['name' => 'test updated'];

        $this->useResource(Team::class, SampleResource::class);

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->patch("/api/companies/{$company->id}/teams/{$team->id}", $payload);

        $this->assertResourceUpdated(
            $response,
            Team::class,
            $team->toArray(),
            $payload,
            ['test-field-from-resource' => 'test-value']
        );
    }

    /** @test */
    public function updating_a_single_resource_and_getting_included_relation(): void
    {
        $company = factory(Company::class)->create()->fresh();
        $team = factory(Team::class)->create(['company_id' => $company->id]);
        $payload = ['name' => 'test updated'];

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->patch("/api/companies/{$company->id}/teams/{$team->id}?include=company", $payload);

        $this->assertResourceUpdated(
            $response,
            Team::class,
            $team->toArray(),
            $payload,
            ['company' => $company->toArray()]
        );
    }

    /** @test */
    public function updating_a_single_relation_resource_calls_repository_hooks_in_order(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        $repository = $this->usePostRepository();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch("/api/users/{$user->id}/posts/{$post->id}", ['title' => 'test post title', 'body' => 'test post body']);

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
    public function updating_multiple_relation_resources_calls_repository_hooks_in_order_for_each_resource(): void
    {
        $user = factory(User::class)->create();
        $posts = factory(Post::class)->times(2)->create(['user_id' => $user->id]);

        $repository = $this->usePostRepository();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->patch("/api/users/{$user->id}/posts/batch", [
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
    public function updating_multiple_relation_resources_if_hook_returns_response(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);
        $payload = ['resources' => [$team->id => ['name' => 'test updated']]];

        Gate::policy(Team::class, GreenPolicy::class);

        app()->bind(
            CompanyTeamsController::class,
            function () {
                $controllerMock = Mockery::mock(CompanyTeamsController::class.'[beforeUpdate]')
                    ->shouldAllowMockingProtectedMethods();
                $controllerMock->shouldReceive('beforeUpdate')->once()->andReturn(response()->json([], 403));

                return $controllerMock;
            }
        );

        $response = $this->patch("/api/companies/{$company->id}/teams/batch", $payload);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('teams', ['name' => 'test updated']);
    }
}
