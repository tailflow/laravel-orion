<?php

namespace Orion\Tests\Feature\Relations\HasMany;

use Illuminate\Support\Facades\Gate;
use Orion\Tests\Feature\TestCase;
use Orion\Tests\Fixtures\App\Http\Resources\SampleCollectionResource;
use Orion\Tests\Fixtures\App\Http\Resources\SampleResource;
use Orion\Tests\Fixtures\App\Models\Company;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Models\Team;
use Orion\Tests\Fixtures\App\Models\User;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;
use Orion\Tests\Fixtures\App\Policies\RedPolicy;

class HasManyRelationStandardIndexOperationsTest extends TestCase
{
    /** @test */
    public function getting_a_list_of_relation_resources_without_authorization_on_relation_model(): void
    {
        $company = factory(Company::class)->create();
        factory(Team::class)->times(5)->create(['company_id' => $company->id]);

        Gate::policy(Team::class, RedPolicy::class);

        $response = $this->get("/api/companies/{$company->id}/teams");

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function getting_a_list_of_relation_resources_without_authorization_on_parent_model(): void
    {
        $company = factory(Company::class)->create();
        factory(Team::class)->times(5)->create(['company_id' => $company->id]);

        Gate::policy(Company::class, RedPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->get("/api/companies/{$company->id}/teams");

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function getting_a_list_of_relation_resources_with_controller_policies(): void
    {
        $company = factory(Company::class)->create();
        $teams = factory(Team::class)->times(5)->create(['company_id' => $company->id]);

        Gate::policy(Company::class, RedPolicy::class);
        Gate::policy(Team::class, RedPolicy::class);

        $response = $this->get("/api/companies_with_policy/{$company->id}/teams");

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator($teams, "companies_with_policy/{$company->id}/teams")
        );
        $this->assertUnauthorizedResponse($this->get("/api/companies/{$company->id}/teams"));
    }

    /** @test */
    public function getting_a_list_of_relation_resources_when_authorized(): void
    {
        $company = factory(Company::class)->create();
        $teams = factory(Team::class)->times(5)->create(['company_id' => $company->id]);

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->get("/api/companies/{$company->id}/teams");

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator($teams, "companies/{$company->id}/teams")
        );
    }

    /** @test */
    public function getting_a_list_of_relation_resources_without_pagination(): void
    {
        $company = factory(Company::class)->create();
        $teams = factory(Team::class)->times(20)->create(['company_id' => $company->id]);

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        app()->bind(
            'orion.paginationEnabled',
            function () {
                return false;
            }
        );

        $response = $this->get("/api/companies/{$company->id}/teams");

        $this->assertResourcesListed(
            $response,
            $teams
        );
    }

    /** @test */
    public function getting_a_paginated_list_of_relation_resources(): void
    {
        $company = factory(Company::class)->create();
        $teams = factory(Team::class)->times(45)->create(['company_id' => $company->id]);

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->get("/api/companies/{$company->id}/teams?page=2");

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator($teams, "companies/{$company->id}/teams", 2)
        );
    }

    /** @test */
    public function getting_a_list_of_soft_deletable_relation_resources_when_with_trashed_query_parameter_is_present(): void
    {
        $user = factory(User::class)->create();
        $trashedPosts = factory(Post::class)->state('trashed')->times(5)->create(['user_id' => $user->id]);
        $posts = factory(Post::class)->times(5)->create(['user_id' => $user->id]);

        Gate::policy(User::class, GreenPolicy::class);
        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->get("/api/users/{$user->id}/posts?with_trashed=true");

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator($trashedPosts->merge($posts), "users/{$user->id}/posts")
        );
    }

    /** @test */
    public function getting_a_list_of_soft_deletable_relation_resources_when_only_trashed_query_parameter_is_present(): void
    {
        $user = factory(User::class)->create();
        $trashedPosts = factory(Post::class)->state('trashed')->times(5)->create(['user_id' => $user->id]);
        factory(Post::class)->times(5)->create(['user_id' => $user->id]);

        Gate::policy(User::class, GreenPolicy::class);
        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->get("/api/users/{$user->id}/posts?only_trashed=true");

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator($trashedPosts, "users/{$user->id}/posts")
        );
    }

    /** @test */
    public function getting_a_list_of_soft_deletable_relation_resources_with_trashed_resources_filtered_out(): void
    {
        $user = factory(User::class)->create();
        $posts = factory(Post::class)->times(5)->create(['user_id' => $user->id]);
        $trashedPosts = factory(Post::class)->state('trashed')->times(5)->create(['user_id' => $user->id]);

        Gate::policy(User::class, GreenPolicy::class);
        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->get("/api/users/{$user->id}/posts");

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator($posts, "users/{$user->id}/posts")
        );
        $response->assertJsonMissing(
            [
                'data' => $trashedPosts->map(
                    function (Post $post) {
                        return $post->toArray();
                    }
                )->toArray(),
            ]
        );
    }

    /** @test */
    public function transforming_a_list_of_relation_resources(): void
    {
        $company = factory(Company::class)->create();
        $teams = factory(Team::class)->times(5)->create(['company_id' => $company->id]);

        $this->useResource(SampleResource::class);

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->get("/api/companies/{$company->id}/teams");

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator($teams, "companies/{$company->id}/teams"),
            ['test-field-from-resource' => 'test-value']
        );
    }

    /** @test */
    public function transforming_a_list_of_relation_resources_using_collection_resource(): void
    {
        $company = factory(Company::class)->create();
        $teams = factory(Team::class)->times(5)->create(['company_id' => $company->id]);

        $this->useCollectionResource(SampleCollectionResource::class);

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->get("/api/companies/{$company->id}/teams");

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator($teams, "companies/{$company->id}/teams"),
            [],
            false
        );
        $response->assertJson(
            [
                'test-field-from-resource' => 'test-value',
            ]
        );
    }

    /** @test */
    public function getting_a_list_of_relation_resources_with_included_relation(): void
    {
        $company = factory(Company::class)->create();
        $teams = factory(Team::class)->times(5)->create()->map(
            function (Team $team) use ($company) {
                $team->company()->associate($company);
                $team->save();
                $team->refresh();

                return $team->toArray();
            }
        );

        Gate::policy(Company::class, GreenPolicy::class);
        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->get("/api/companies/{$company->id}/teams?include=company");

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator($teams, "companies/{$company->id}/teams")
        );
    }

    /** @test */
    public function getting_a_list_of_relation_resources_filtered_with_or_type(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id, 'title' => 'match'])->fresh();
        factory(Post::class)->create(['user_id' => factory(User::class)->create()->id, 'title' => 'match']);

        Gate::policy(User::class, GreenPolicy::class);
        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->post(
            "/api/users/{$user->id}/posts/search",
            [
                'filters' => [
                    ['type' => 'or', 'field' => 'title', 'operator' => '=', 'value' => 'match'],
                ],
            ]
        );

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator([$post], "users/{$user->id}/posts/search")
        );
    }

    /** @test */
    public function getting_a_list_of_relation_resources_filtered_by_field_rewritten_in_hook_with_json_request(): void
    {
        $user = factory(User::class)->create();
        $matchingPost = factory(Post::class)->create(
            ['user_id' => $user->id, 'title' => 'match', 'body' => 'no match']
        )->fresh();
        factory(Post::class)->create(['user_id' => $user->id, 'title' => 'no match', 'body' => 'match']);

        Gate::policy(User::class, GreenPolicy::class);
        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->json(
            'POST',
            "/api/users/{$user->id}/posts/search",
            [
                'filters' => [
                    ['field' => 'body', 'value' => 'match'],
                ],
            ]
        );

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator([$matchingPost], "users/{$user->id}/posts/search")
        );
    }
}
