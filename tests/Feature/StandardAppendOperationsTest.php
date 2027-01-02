<?php

declare(strict_types=1);

namespace Orion\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;

class StandardAppendOperationsTest extends TestCase
{
    /** @test */
    public function getting_a_list_of_resources_with_always_appended_attributes(): void
    {
        $post = factory(Post::class)->create()->fresh();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->get('/api/posts_with_appends');

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator([$post->append('excerpt')->toArray()], 'posts_with_appends')
        );
    }

    /** @test */
    public function getting_a_list_of_resources_with_requested_appends(): void
    {
        $post = factory(Post::class)->create()->fresh();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->get('/api/posts_with_appends?append=slug');

        $this->assertResourcesPaginated(
            $response,
            $this->makePaginator([$post->append(['excerpt', 'slug'])->toArray()], 'posts_with_appends')
        );
    }

    /** @test */
    public function getting_a_single_resource_with_always_appended_attributes(): void
    {
        $post = factory(Post::class)->create()->fresh();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->get("/api/posts_with_appends/{$post->id}");

        $this->assertResourceShown($response, $post->append('excerpt')->toArray());
    }

    /** @test */
    public function getting_a_single_resource_with_requested_appends(): void
    {
        $post = factory(Post::class)->create()->fresh();

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->get("/api/posts_with_appends/{$post->id}?append=slug");

        $this->assertResourceShown($response, $post->append(['excerpt', 'slug'])->toArray());
    }

    /** @test */
    public function storing_a_single_resource_with_requested_appends(): void
    {
        $payload = ['title' => 'test post title', 'body' => 'test post body'];

        Gate::policy(Post::class, GreenPolicy::class);

        $response = $this->post('/api/posts_with_appends?append=slug', $payload);

        $this->assertResourceStored(
            $response,
            Post::class,
            $payload,
            ['excerpt' => Post::query()->first()->excerpt, 'slug' => 'test-post-title']
        );
    }
}
