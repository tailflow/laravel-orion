<?php

declare(strict_types=1);

namespace Orion\Tests\Feature\Relations\HasMany;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Orion\Repositories\Repository;
use Orion\Tests\Feature\TestCase;
use Orion\Tests\Fixtures\App\Http\Requests\TeamRequest;
use Orion\Tests\Fixtures\App\Http\Resources\SampleResource;
use Orion\Tests\Fixtures\App\Models\Company;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Models\Team;
use Orion\Tests\Fixtures\App\Models\User;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;
use Orion\Tests\Fixtures\App\Policies\RedPolicy;

class HasManyRelationStandardStoreOperationsTest extends TestCase
{
    /** @test */
    public function storing_a_single_relation_resource_without_authorization(): void
    {
        $company = factory(Company::class)->create();
        $payload = ['name' => 'test stored'];

        Gate::policy(Team::class, RedPolicy::class);

        $response = $this->post("/api/companies/{$company->id}/teams", $payload);

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function storing_a_single_relation_resource_when_authorized(): void
    {
        $company = factory(Company::class)->create();
        $payload = ['name' => 'test stored'];

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post("/api/companies/{$company->id}/teams", $payload);

        $this->assertResourceStored($response, Team::class, $payload);
    }

    /** @test */
    public function storing_a_single_relation_resource_with_only_fillable_fields(): void
    {
        $company = factory(Company::class)->create();
        $payload = ['name' => 'test stored', 'active' => false];

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post("/api/companies/{$company->id}/teams", $payload);

        $this->assertResourceStored(
            $response,
            Team::class,
            ['name' => 'test stored']
        );
        $this->assertDatabaseMissing('teams', ['active' => false]);
        $response->assertJsonMissing(['active' => false]);
    }

    /** @test */
    public function storing_a_single_relation_resource_when_validation_fails(): void
    {
        $company = factory(Company::class)->create();
        $payload = ['name' => 'test stored', 'description' => 5];

        $this->useRequest(Team::class, TeamRequest::class);

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post("/api/companies/{$company->id}/teams", $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors' => ['description']]);
        $this->assertDatabaseMissing('teams', ['description' => 5]);
    }

    /** @test */
    public function transforming_a_single_stored_relation_resource(): void
    {
        $company = factory(Company::class)->create();
        $payload = ['name' => 'test stored'];

        $this->useResource(Team::class, SampleResource::class);

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post("/api/companies/{$company->id}/teams", $payload);

        $this->assertResourceStored($response, Team::class, $payload, ['test-field-from-resource' => 'test-value']);
    }

    /** @test */
    public function storing_a_single_relation_resource_and_getting_included_relation(): void
    {
        $company = factory(Company::class)->create();
        $payload = ['name' => 'test stored'];

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post("/api/companies/{$company->id}/teams?include=company", $payload);

        $this->assertResourceStored($response, Team::class, $payload, ['company' => $company->fresh()->toArray()]);
    }

    /** @test */
    public function storing_a_single_relation_resource_with_not_whitelisted_include(): void
    {
        $company = factory(Company::class)->create();
        $payload = ['name' => 'test stored'];

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post("/api/companies/{$company->id}/teams?include=not_whitelisted", $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors' => ['include']]);
        $this->assertDatabaseMissing('teams', ['name' => 'test stored']);
    }

    /** @test */
    public function storing_multiple_relation_resources_with_not_whitelisted_include(): void
    {
        $company = factory(Company::class)->create();
        $payload = ['resources' => [['name' => 'test stored']]];

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post("/api/companies/{$company->id}/teams/batch?include=not_whitelisted", $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors' => ['include']]);
        $this->assertDatabaseMissing('teams', ['name' => 'test stored']);
    }

    /** @test */
    public function storing_multiple_relation_resources_made_by_the_repository(): void
    {
        $company = factory(Company::class)->create();
        $payload = ['resources' => [['name' => 'test stored']]];

        $this->app->bind(Repository::class, function () {
            return new class extends Repository {
                public function make(array $attributes = []): Model
                {
                    $entity = parent::make($attributes);
                    $entity->description = 'made by repository';

                    return $entity;
                }
            };
        });

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post("/api/companies/{$company->id}/teams/batch", $payload);

        $response->assertOk();
        $this->assertDatabaseHas('teams', ['name' => 'test stored', 'description' => 'made by repository']);
    }

    /** @test */
    public function storing_a_single_relation_resource_calls_repository_hooks_in_order(): void
    {
        $user = factory(User::class)->create();

        $repository = $this->usePostRepository();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->post("/api/users/{$user->id}/posts", ['title' => 'test post title', 'body' => 'test post body']);

        $response->assertCreated();
        $this->assertSame(
            [
                'store',
                'beforeStore',
                'beforeSave',
                'performStore',
                'afterSave',
                'afterStore',
            ],
            $repository->calledMethods
        );
    }

    /** @test */
    public function storing_a_single_relation_resource_sets_parent_key_before_repository_hooks(): void
    {
        $user = factory(User::class)->create();

        $repository = new class extends Repository {
            public mixed $parentKey = null;

            public function beforeStore(Model $entity, array &$attributes): static
            {
                $this->parentKey = $entity->user_id;

                return $this;
            }
        };
        $this->app->instance(Repository::class, $repository);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->post("/api/users/{$user->id}/posts", ['title' => 'test post title', 'body' => 'test post body']);

        $response->assertCreated();
        $this->assertEquals($user->id, $repository->parentKey);
    }

    /** @test */
    public function storing_a_single_relation_resource_with_parent_key(): void
    {
        $user = factory(User::class)->create();
        $anotherUser = factory(User::class)->create();
        $payload = ['title' => 'test post title', 'body' => 'test post body', 'user_id' => $anotherUser->id];

        $this->app->bind(Repository::class, function () {
            return new class extends Repository {
                protected function performFill(Model $entity, array $attributes): static
                {
                    $entity->fill($attributes);

                    return $this;
                }
            };
        });

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->post("/api/users/{$user->id}/posts", $payload);

        $response->assertCreated();
        $this->assertDatabaseHas('posts', ['title' => 'test post title', 'user_id' => $user->id]);
        $this->assertDatabaseMissing('posts', ['user_id' => $anotherUser->id]);
    }

    /** @test */
    public function storing_multiple_relation_resources_calls_repository_hooks_in_order_for_each_resource(): void
    {
        $user = factory(User::class)->create();

        $repository = $this->usePostRepository();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->post("/api/users/{$user->id}/posts/batch", [
            'resources' => [
                ['title' => 'test post title', 'body' => 'test post body'],
                ['title' => 'test post title', 'body' => 'test post body'],
            ],
        ]);

        $response->assertOk();
        $this->assertSame(
            [
                'store',
                'beforeStore',
                'beforeSave',
                'performStore',
                'afterSave',
                'afterStore',
                'store',
                'beforeStore',
                'beforeSave',
                'performStore',
                'afterSave',
                'afterStore',
            ],
            $repository->calledMethods
        );
    }
}
