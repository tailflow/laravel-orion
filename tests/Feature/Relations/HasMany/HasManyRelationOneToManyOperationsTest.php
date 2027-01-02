<?php

declare(strict_types=1);

namespace Orion\Tests\Feature\Relations\HasMany;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Orion\Tests\Feature\TestCase;
use Orion\Tests\Fixtures\App\Drivers\TwoRouteParameterKeyResolver;
use Orion\Tests\Fixtures\App\Http\Resources\SampleResource;
use Orion\Tests\Fixtures\App\Models\Company;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Models\Team;
use Orion\Tests\Fixtures\App\Models\User;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;
use Orion\Tests\Fixtures\App\Policies\RedPolicy;

class HasManyRelationOneToManyOperationsTest extends TestCase
{
    /** @test */
    public function associating_relation_resource_when_parent_model_is_unauthorized(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create();

        Gate::policy(Company::class, RedPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post(
            "/api/companies/{$company->id}/teams/associate",
            [
                'related_key' => $team->id,
            ]
        );

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function associating_relation_resource_when_relation_model_is_unauthorized(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create();

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, RedPolicy::class);

        $response = $this->post(
            "/api/companies/{$company->id}/teams/associate",
            [
                'related_key' => $team->id,
            ]
        );

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function associating_relation_resource_with_no_related_key_provided(): void
    {
        $company = factory(Company::class)->create();
        factory(Team::class)->create();

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post("/api/companies/{$company->id}/teams/associate");

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors' => ['related_key']]);
    }

    /** @test */
    public function associating_relation_resource_when_authorized(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create();

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post(
            "/api/companies/{$company->id}/teams/associate",
            [
                'related_key' => $team->id,
            ]
        );

        $this->assertResourceAssociated($response, $company, $team, 'company');
    }

    /** @test */
    public function associating_relation_resource_calls_repository_hooks_in_order(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create();

        $repository = $this->usePostRepository();

        Gate::policy(User::class, GreenPolicy::class);
        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->post("/api/users/{$user->id}/posts/associate", ['related_key' => $post->id]);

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
    public function associating_relation_resource_with_controller_policies(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create();

        Gate::policy(Company::class, RedPolicy::class);
        Gate::policy(Team::class, RedPolicy::class);

        $response = $this->post(
            "/api/companies_with_policy/{$company->id}/teams/associate",
            [
                'related_key' => $team->id,
            ]
        );

        $this->assertResourceAssociated($response, $company, $team, 'company');
        $this->assertUnauthorizedResponse(
            $this->post("/api/companies/{$company->id}/teams/associate", ['related_key' => $team->id])
        );
    }

    /** @test */
    public function associating_relation_resource_and_getting_included_relation(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create();

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post(
            "/api/companies/{$company->id}/teams/associate?include=company",
            [
                'related_key' => $team->id,
            ]
        );

        $this->assertResourceAssociated(
            $response,
            $company,
            $team,
            'company',
            ['company' => $company->fresh()->toArray()]
        );
    }

    /** @test */
    public function associating_relation_resource_with_requested_appends(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['title' => 'test post title']);

        Gate::policy(User::class, GreenPolicy::class);
        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->post(
            "/api/users/{$user->id}/posts_with_appends/associate?append=slug",
            [
                'related_key' => $post->id,
            ]
        );

        $this->assertResourceAssociated($response, $user, $post, 'user', ['slug' => 'test-post-title']);
    }

    /** @test */
    public function transforming_an_associated_relation_resource(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create();

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $this->useResource(Team::class, SampleResource::class);

        $response = $this->post(
            "/api/companies/{$company->id}/teams/associate",
            [
                'related_key' => $team->id,
            ]
        );

        $this->assertResourceAssociated(
            $response,
            $company,
            $team,
            'company',
            ['test-field-from-resource' => 'test-value']
        );
    }

    /** @test */
    public function dissociating_relation_resource_when_unauthorized(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);

        Gate::policy(Team::class, RedPolicy::class);

        $response = $this->delete("/api/companies/{$company->id}/teams/{$team->id}/dissociate");

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function dissociating_relation_resource_when_authorized(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->delete("/api/companies/{$company->id}/teams/{$team->id}/dissociate");

        $this->assertResourceDissociated($response, $team, 'company');
    }

    /** @test */
    public function dissociating_relation_resource_calls_repository_hooks_in_order(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        $repository = $this->usePostRepository();

        Gate::policy(User::class, GreenPolicy::class);
        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/users/{$user->id}/posts/{$post->id}/dissociate");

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
    public function dissociating_relation_resource_and_getting_included_relation(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->delete("/api/companies/{$company->id}/teams/{$team->id}/dissociate?include=company");

        $this->assertResourceDissociated(
            $response,
            $team,
            'company',
            ['company' => null]
        );
    }

    /** @test */
    public function transforming_a_dissociated_relation_resource_when_authorized(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $this->useResource(Team::class, SampleResource::class);

        $response = $this->delete("/api/companies/{$company->id}/teams/{$team->id}/dissociate");

        $this->assertResourceDissociated(
            $response,
            $team,
            'company',
            ['test-field-from-resource' => 'test-value']
        );
    }

    /** @test */
    public function associating_relation_resource_with_multiple_route_parameters(): void
    {
        $this->useKeyResolver(TwoRouteParameterKeyResolver::class);

        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create();

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post(
            "/api/v1/companies/{$company->id}/teams/associate",
            [
                'related_key' => $team->id,
            ]
        );

        $this->assertResourceAssociated($response, $company, $team, 'company');
    }

    /** @test */
    public function associating_relation_resource_with_multiple_route_parameters_fails_with_default_key_resolver(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $this->withoutExceptionHandling();
            $this->expectException(QueryException::class);
        }

        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create();

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post(
            "/api/v1/companies/{$company->id}/teams/associate",
            [
                'related_key' => $team->id,
            ]
        );

        $response->assertNotFound();
    }

    /** @test */
    public function disassociating_relation_resource_with_multiple_route_parameters(): void
    {
        $this->useKeyResolver(TwoRouteParameterKeyResolver::class);

        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->delete("/api/v1/companies/{$company->id}/teams/{$team->id}/dissociate");

        $this->assertResourceDissociated($response, $team, 'company');
    }

    /** @test */
    public function disassociating_relation_resource_with_multiple_route_parameters_fails_with_default_key_resolver(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $this->withoutExceptionHandling();
            $this->expectException(QueryException::class);
        }

        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create();

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->post(
            "/api/v1/companies/{$company->id}/teams/associate",
            [
                'related_key' => $team->id,
            ]
        );

        $response->assertNotFound();
    }
}
