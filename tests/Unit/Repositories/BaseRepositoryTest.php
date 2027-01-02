<?php

declare(strict_types=1);

namespace Orion\Tests\Unit\Repositories;

use Error;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Orion\Repositories\BaseRepository;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Unit\TestCase;

class BaseRepositoryTest extends TestCase
{
    /** @test */
    public function rolling_back_only_the_failed_restore_inside_an_outer_transaction(): void
    {
        config(['orion.transactions.enabled' => true]);

        $trashedPost = factory(Post::class)->state('trashed')->create();

        $repository = new class extends BaseRepository {
            public function model(): string
            {
                return Post::class;
            }

            public function afterRestore(Model $entity): static
            {
                throw new Exception('Restore failed.');
            }
        };

        DB::beginTransaction();

        $post = factory(Post::class)->create();

        try {
            $repository->restore($trashedPost);
        } catch (Exception $exception) {
            self::assertSame('Restore failed.', $exception->getMessage());
        }

        $this->assertSoftDeleted('posts', ['id' => $trashedPost->id]);
        $this->assertDatabaseHas('posts', ['id' => $post->id]);

        DB::rollBack();
    }
    /** @test */
    public function rolling_back_when_a_repository_hook_throws_an_error(): void
    {
        config(['orion.transactions.enabled' => true]);

        $repository = new class extends BaseRepository {
            public function model(): string
            {
                return Post::class;
            }

            public function afterStore(Model $entity): static
            {
                throw new Error('Store failed.');
            }
        };

        try {
            $repository->store(['title' => 'test post title', 'body' => 'test post body']);
        } catch (Error $error) {
            self::assertSame('Store failed.', $error->getMessage());
        }

        $this->assertDatabaseMissing('posts', ['title' => 'test post title']);
    }

    /** @test */
    public function storing_the_given_model(): void
    {
        $repository = new class extends BaseRepository {
            public function model(): string
            {
                return Post::class;
            }
        };
        $post = new Post(['title' => 'test post title']);

        $storedPost = $repository->store(['body' => 'test post body'], $post);

        self::assertSame($post, $storedPost);
        $this->assertDatabaseHas('posts', ['title' => 'test post title', 'body' => 'test post body']);
    }
}
