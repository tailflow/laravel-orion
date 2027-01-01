<?php

declare(strict_types=1);

namespace Orion\Tests\Feature\Relations\HasMany;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Orion\Repositories\Repository;
use Orion\Tests\Feature\TestCase;
use Orion\Tests\Fixtures\App\Http\Resources\SampleResource;
use Orion\Tests\Fixtures\App\Models\AccessKey;
use Orion\Tests\Fixtures\App\Models\AccessKeyScope;
use Orion\Tests\Fixtures\App\Models\Company;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Models\Team;
use Orion\Tests\Fixtures\App\Models\User;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;
use Orion\Tests\Fixtures\App\Policies\RedPolicy;

class HasManyRelationStandardDeleteOperationsTest extends TestCase
{
    /** @test */
    public function trashing_a_single_soft_deletable_relation_resource_without_authorization(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        Gate::policy(Post::class, RedPolicy::class);

        $response = $this->delete("/api/users/{$user->id}/posts/{$post->id}");

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function deleting_a_single_relation_resource_without_authorization(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id]);

        Gate::policy(Team::class, RedPolicy::class);

        $response = $this->delete("/api/companies/{$company->id}/teams/{$team->id}");

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function force_deleting_a_single_relation_resource_without_authorization(): void
    {
        $user = factory(User::class)->create();
        $trashedPost = factory(Post::class)->state('trashed')->create(['user_id' => $user->id]);

        Gate::policy(Post::class, RedPolicy::class);

        $response = $this->delete("/api/users/{$user->id}/posts/{$trashedPost->id}?force=true");

        $this->assertUnauthorizedResponse($response);
    }

    /** @test */
    public function trashing_a_single_soft_deletable_relation_resource_when_authorized(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/users/{$user->id}/posts/{$post->id}");

        $this->assertResourceTrashed($response, $post);
    }

    /** @test */
    public function trashing_a_single_soft_deletable_relation_resource_with_custom_key(): void
    {
        $accessKey = factory(AccessKey::class)->create();
        $accessKeyScope = factory(AccessKeyScope::class)->create(['access_key_id' => $accessKey->id]);

        Gate::policy(AccessKeyScope::class, GreenPolicy::class);

        $response = $this->delete("/api/access_keys/{$accessKey->key}/scopes/{$accessKeyScope->scope}");

        $this->assertResourceTrashed($response, $accessKeyScope);
    }

    /** @test */
    public function deleting_a_single_relation_resource_when_authorized(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id])->fresh();

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->delete("/api/companies/{$company->id}/teams/{$team->id}");

        $this->assertResourceDeleted($response, $team);
    }

    /** @test */
    public function force_deleting_a_single_trashed_relation_resource_when_authorized(): void
    {
        $user = factory(User::class)->create();
        $trashedPost = factory(Post::class)->state('trashed')->create(['user_id' => $user->id])->fresh();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/users/{$user->id}/posts/{$trashedPost->id}?force=true");

        $this->assertResourceDeleted($response, $trashedPost);
    }

    /** @test */
    public function deleting_a_single_trashed_relation_resource_without_trashed_query_parameter(): void
    {
        $user = factory(User::class)->create();
        $trashedPost = factory(Post::class)->state('trashed')->create(['user_id' => $user->id]);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/users/{$user->id}/posts/{$trashedPost->id}");

        $response->assertNotFound();
        $response->assertJsonStructure(['message']);
        $this->assertDatabaseHas('posts', $trashedPost->getAttributes());
    }

    /** @test */
    public function deleting_a_single_trashed_relation_resource_with_trashed_query_parameter(): void
    {
        $user = factory(User::class)->create();
        $trashedPost = factory(Post::class)->state('trashed')->create(['user_id' => $user->id]);

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/users/{$user->id}/posts/{$trashedPost->id}?with_trashed=true");

        $response->assertNotFound();
        $response->assertJsonStructure(['message']);
        $this->assertDatabaseHas('posts', $trashedPost->getAttributes());
    }

    /** @test */
    public function transforming_a_single_deleted_relation_resource(): void
    {
        $company = factory(Company::class)->create();
        $team = factory(Team::class)->create(['company_id' => $company->id])->fresh();

        $this->useResource(Team::class, SampleResource::class);

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->delete("/api/companies/{$company->id}/teams/{$team->id}");

        $this->assertResourceDeleted($response, $team, ['test-field-from-resource' => 'test-value']);
    }

    /** @test */
    public function deleting_a_single_relation_resource_and_getting_included_relation(): void
    {
        $company = factory(Company::class)->create()->fresh();
        $team = factory(Team::class)->create(['company_id' => $company->id])->fresh();

        Gate::policy(Team::class, GreenPolicy::class);

        $response = $this->delete("/api/companies/{$company->id}/teams/{$team->id}?include=company");

        $this->assertResourceDeleted($response, $team, ['company' => $company->toArray()]);
    }

    /** @test */
    public function trashing_the_remaining_relation_resources_when_the_repository_force_deletes_one_of_multiple_resources(): void
    {
        $user = factory(User::class)->create();
        $forceDeletedPost = factory(Post::class)->create(['user_id' => $user->id, 'title' => 'force deleted']);
        $trashedPost = factory(Post::class)->create(['user_id' => $user->id]);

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

        $response = $this->delete(
            "/api/users/{$user->id}/posts/batch",
            ['resources' => [$forceDeletedPost->id, $trashedPost->id]]
        );

        $response->assertOk();
        $this->assertDatabaseMissing('posts', ['id' => $forceDeletedPost->id]);
        $this->assertSoftDeleted('posts', ['id' => $trashedPost->id]);
    }

    /** @test */
    public function deleting_a_single_relation_resource_calls_repository_hooks_in_order(): void
    {
        $user = factory(User::class)->create();
        $post = factory(Post::class)->create(['user_id' => $user->id]);

        $repository = $this->usePostRepository();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/users/{$user->id}/posts/{$post->id}");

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
    public function deleting_multiple_relation_resources_calls_repository_hooks_in_order_for_each_resource(): void
    {
        $user = factory(User::class)->create();
        $posts = factory(Post::class)->times(2)->create(['user_id' => $user->id]);

        $repository = $this->usePostRepository();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->delete("/api/users/{$user->id}/posts/batch", ['resources' => $posts->pluck('id')->all()]);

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
}
