<?php

declare(strict_types=1);

namespace Orion\Tests\Unit\Drivers\Standard;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Routing\Route;
use JsonException;
use Mockery;
use Orion\Drivers\Standard\ParamsValidator;
use Orion\Drivers\Standard\QueryBuilder;
use Orion\Drivers\Standard\RelationsResolver;
use Orion\Drivers\Standard\SearchBuilder;
use Orion\Http\Requests\Request;
use Orion\Tests\Fixtures\App\Models\Comment;
use Orion\Tests\Fixtures\App\Models\Post;
use Orion\Tests\Fixtures\App\Models\PostMeta;
use Orion\Tests\Fixtures\App\Models\Team;
use Orion\Tests\Fixtures\App\Models\User;
use Orion\Tests\Unit\Drivers\Standard\Stubs\ControllerStub;
use Orion\Tests\Unit\Drivers\Standard\Stubs\StubModel;
use Orion\Tests\Unit\Drivers\Standard\Stubs\StubPostMeta;
use Orion\Tests\Unit\TestCase;

class QueryBuilderTest extends TestCase
{
    /**
     * @test
     * @throws JsonException
     */
    public function building_query_for_index_endpoint(): void
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('GET', '/api/posts', [ControllerStub::class, 'index']);
            }
        );

        $query = Post::query();

        $queryBuilderMock = Mockery::mock(QueryBuilder::class)->makePartial();
        $queryBuilderMock->setIntermediateMode(false);
        $queryBuilderMock->shouldReceive('applyScopesToQuery')->with($query, $request)->never();
        $queryBuilderMock->shouldReceive('applyFiltersToQuery')->with($query, $request)->never();
        $queryBuilderMock->shouldReceive('applySearchingToQuery')->with($query, $request)->never();
        $queryBuilderMock->shouldReceive('applySortingToQuery')->with($query, $request)->never();

        $queryBuilderMock->shouldReceive('applyIncludesToQuery')->with($query, $request)->once();
        $queryBuilderMock->shouldReceive('applyAggregatesToQuery')->with($query, $request)->once();
        $queryBuilderMock->shouldReceive('applySoftDeletesToQuery')->with($query, $request)->once();

        $this->assertSame($query, $queryBuilderMock->buildQuery($query, $request));
    }

    /**
     * @test
     * @throws JsonException
     */
    public function building_query_for_search_endpoint(): void
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('GET', '/api/posts', [ControllerStub::class, 'search']);
            }
        );

        $query = Post::query();

        $queryBuilderMock = Mockery::mock(QueryBuilder::class)->makePartial();
        $queryBuilderMock->setIntermediateMode(false);
        $queryBuilderMock->shouldReceive('applyScopesToQuery')->with($query, $request)->once();
        $queryBuilderMock->shouldReceive('applyFiltersToQuery')->with($query, $request)->once();
        $queryBuilderMock->shouldReceive('applySearchingToQuery')->with($query, $request)->once();
        $queryBuilderMock->shouldReceive('applySortingToQuery')->with($query, $request)->once();
        $queryBuilderMock->shouldReceive('applySoftDeletesToQuery')->with($query, $request)->once();
        $queryBuilderMock->shouldReceive('applyIncludesToQuery')->with($query, $request)->once();
        $queryBuilderMock->shouldReceive('applyAggregatesToQuery')->with($query, $request)->once();

        $this->assertSame($query, $queryBuilderMock->buildQuery($query, $request));
    }

    /**
     * @test
     * @throws JsonException
     */
    public function building_query_for_show_endpoint(): void
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('GET', '/api/posts/1', [ControllerStub::class, 'show']);
            }
        );

        $query = Post::query();

        $queryBuilderMock = Mockery::mock(QueryBuilder::class)->makePartial();
        $queryBuilderMock->setIntermediateMode(false);
        $queryBuilderMock->shouldReceive('applyScopesToQuery')->with($query, $request)->never();
        $queryBuilderMock->shouldReceive('applyFiltersToQuery')->with($query, $request)->never();
        $queryBuilderMock->shouldReceive('applySearchingToQuery')->with($query, $request)->never();
        $queryBuilderMock->shouldReceive('applySortingToQuery')->with($query, $request)->never();
        $queryBuilderMock->shouldReceive('applySoftDeletesToQuery')->with($query, $request)->once();
        $queryBuilderMock->shouldReceive('applyIncludesToQuery')->with($query, $request)->once();
        $queryBuilderMock->shouldReceive('applyAggregatesToQuery')->with($query, $request)->once();

        $this->assertSame($query, $queryBuilderMock->buildQuery($query, $request));
    }

    /** @test */
    public function applying_scopes_to_query(): void
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('GET', '/api/posts', [ControllerStub::class, 'index']);
            }
        );
        $request->query->set(
            'scopes',
            [
                ['name' => 'published'],
                ['name' => 'publishedAt', 'parameters' => ['2019-01-01 09:35:14']],
            ]
        );

        $postA = factory(Post::class)->create(['publish_at' => '2019-01-01 09:35:14']);
        $postB = factory(Post::class)->create(['publish_at' => '2020-02-01 09:35:14']);
        $postC = factory(Post::class)->create();

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator(['published', 'publishedAt']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applyScopesToQuery($query, $request);

        $posts = $query->get();

        $this->assertCount(1, $posts);
        $this->assertSame($postA->id, $posts->first()->id);
    }

    /** @test */
    public function include_relations_do_not_overwrite_scopes_with_same_relations(): void
    {
        $request = new Request(['include' => 'comments']);
        $request->setRouteResolver(
            function () {
                return new Route('POST', '/api/posts/search', [ControllerStub::class, 'search']);
            }
        );
        $request->query->set(
            'scopes',
            [
                ['name' => 'orderComments', 'parameters' => ['asc']],
            ]
        );

        $post = factory(Post::class)->create();

        $commentA = factory(Comment::class)->make(['created_at' => Carbon::parse('2019-01-01 09:35:14')]);
        $commentA->commentable()->associate($post);
        $commentA->save();

        $commentB = factory(Comment::class)->make(['created_at' => Carbon::parse('2018-01-01 09:35:14')]);
        $commentB->commentable()->associate($post);
        $commentB->save();

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator(['orderComments'], [], [], [], ['comments']),
            new RelationsResolver(['comments'], []),
            new SearchBuilder([])
        );
        $queryBuilder->buildQuery($query, $request);

        $posts = $query->get();

        $dates = $posts->first()->comments->map(function(Comment $comment) {
            return $comment->created_at;
        });

        $this->assertTrue(Carbon::parse($dates->first())->isBefore(Carbon::parse($dates->last())));
    }

    /**
     * @test
     * @throws JsonException
     */
    public function applying_model_level_fields_filters_with_singular_values(): void
    {
        $request = $this->makeRequestWithFilters(
            [
                ['field' => 'title', 'operator' => '=', 'value' => 'test post'],
                ['type' => 'or', 'field' => 'tracking_id', 'operator' => '=', 'value' => 5],
            ]
        );

        $postA = factory(Post::class)->create(['title' => 'test post', 'tracking_id' => 1]);
        $postB = factory(Post::class)->create(['title' => 'another test post', 'tracking_id' => 5]);
        $postC = factory(Post::class)->create(['title' => 'different post', 'tracking_id' => 10]);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], ['title', 'tracking_id']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applyFiltersToQuery($query, $request);

        $posts = $query->get();

        $this->assertCount(2, $posts);
        $this->assertTrue($posts->contains('id', $postA->id));
        $this->assertTrue($posts->contains('id', $postB->id));
        $this->assertFalse($posts->contains('id', $postC->id));
    }

    protected function makeRequestWithFilters(array $filters): Request
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('GET', '/api/tags', [ControllerStub::class, 'index']);
            }
        );
        $request->query->set('filters', $filters);

        return $request;
    }

    /**
     * @test
     * @throws JsonException
     */
    public function applying_model_level_fields_filters_with_multiple_values(): void
    {
        $request = $this->makeRequestWithFilters(
            [
                ['field' => 'title', 'operator' => 'in', 'value' => ['test post', 'something else']],
                ['type' => 'or', 'field' => 'tracking_id', 'operator' => 'in', 'value' => [5, 10]],
            ]
        );

        $postA = factory(Post::class)->create(['title' => 'test post', 'tracking_id' => 1]);
        $postB = factory(Post::class)->create(['title' => 'another test post', 'tracking_id' => 10]);
        $postC = factory(Post::class)->create(['title' => 'different post', 'tracking_id' => 15]);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], ['title', 'tracking_id']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applyFiltersToQuery($query, $request);

        $tags = $query->get();

        $this->assertCount(2, $tags);
        $this->assertTrue($tags->contains('id', $postA->id));
        $this->assertTrue($tags->contains('id', $postB->id));
        $this->assertFalse($tags->contains('id', $postC->id));
    }

    /**
     * @test
     * @throws JsonException
     */
    public function applying_relation_level_fields_filters_with_singular_values(): void
    {
        $request = $this->makeRequestWithFilters(
            [
                ['field' => 'user.name', 'operator' => '=', 'value' => 'test user A'],
                ['type' => 'or', 'field' => 'user.name', 'operator' => '=', 'value' => 'test user B'],
            ]
        );

        $postAUser = factory(User::class)->create(['name' => 'test user A']);
        $postA = factory(Post::class)->create(['user_id' => $postAUser->id]);

        $postBUser = factory(User::class)->create(['name' => 'test user B']);
        $postB = factory(Post::class)->create(['user_id' => $postBUser->id]);

        $postCUser = factory(User::class)->create(['name' => 'test user C']);
        $postC = factory(Post::class)->create(['user_id' => $postCUser->id]);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], ['user.name']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applyFiltersToQuery($query, $request);

        $posts = $query->get();

        $this->assertCount(2, $posts);
        $this->assertTrue($posts->contains('id', $postA->id));
        $this->assertTrue($posts->contains('id', $postB->id));
        $this->assertFalse($posts->contains('id', $postC->id));
    }

    /**
     * @test
     * @throws JsonException
     */
    public function applying_relation_level_fields_filters_with_multiple_values(): void
    {
        $request = $this->makeRequestWithFilters(
            [
                ['field' => 'user.name', 'operator' => 'in', 'value' => ['test user A', 'test user B']],
                ['type' => 'or', 'field' => 'user.name', 'operator' => 'in', 'value' => ['test user C']],
            ]
        );

        $postAUser = factory(User::class)->create(['name' => 'test user A']);
        $postA = factory(Post::class)->create(['user_id' => $postAUser->id]);

        $postBUser = factory(User::class)->create(['name' => 'test user B']);
        $postB = factory(Post::class)->create(['user_id' => $postBUser->id]);

        $postCUser = factory(User::class)->create(['name' => 'test user C']);
        $postC = factory(Post::class)->create(['user_id' => $postCUser->id]);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], ['user.name']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applyFiltersToQuery($query, $request);

        $posts = $query->get();

        $this->assertCount(3, $posts);
        $this->assertTrue($posts->contains('id', $postA->id));
        $this->assertTrue($posts->contains('id', $postB->id));
        $this->assertTrue($posts->contains('id', $postC->id));
    }

    /**
     * @test
     * @throws JsonException
     */
    public function applying_filters_with_not_in_operator(): void
    {
        $request = $this->makeRequestWithFilters(
            [
                ['field' => 'title', 'operator' => 'not in', 'value' => ['test post A', 'test post B']],
            ]
        );

        $postA = factory(Post::class)->create(['title' => 'test post A']);
        $postB = factory(Post::class)->create(['title' => 'test post B']);
        $postC = factory(Post::class)->create(['title' => 'test post C']);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], ['title']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applyFiltersToQuery($query, $request);

        $posts = $query->get();

        $this->assertCount(1, $posts);
        $this->assertFalse($posts->contains('id', $postA->id));
        $this->assertFalse($posts->contains('id', $postB->id));
        $this->assertTrue($posts->contains('id', $postC->id));
    }

    /**
     * @test
     * @throws JsonException
     */
    public function applying_filters_with_not_in_operator_and_or_type(): void
    {
        $request = $this->makeRequestWithFilters(
            [
                ['field' => 'title', 'operator' => '=', 'value' => 'test post A'],
                ['type' => 'or', 'field' => 'title', 'operator' => 'not in', 'value' => ['test post A', 'test post B']],
            ]
        );

        $postA = factory(Post::class)->create(['title' => 'test post A']);
        $postB = factory(Post::class)->create(['title' => 'test post B']);
        $postC = factory(Post::class)->create(['title' => 'test post C']);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], ['title']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applyFiltersToQuery($query, $request);

        $posts = $query->get();

        $this->assertCount(2, $posts);
        $this->assertTrue($posts->contains('id', $postA->id));
        $this->assertFalse($posts->contains('id', $postB->id));
        $this->assertTrue($posts->contains('id', $postC->id));
    }

    /** @test */
    public function searching_on_model_fields(): void
    {
        $request = $this->makeRequestWithSearch(
            [
                'value' => 'example',
            ]
        );

        $postA = factory(Post::class)->create(['title' => 'title example']);
        $postB = factory(Post::class)->create(['title' => 'example title']);
        $postC = factory(Post::class)->create(['title' => 'title with example in the middle']);
        $postD = factory(Post::class)->create(['title' => 'not matching title', 'body' => 'but matching example body']);
        $postE = factory(Post::class)->create(['title' => 'not matching title']);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], []),
            new RelationsResolver([], []),
            new SearchBuilder(['title', 'body'])
        );
        $queryBuilder->applySearchingToQuery($query, $request);

        $posts = $query->get();

        $this->assertCount(4, $posts);
        $this->assertTrue($posts->contains('id', $postA->id));
        $this->assertTrue($posts->contains('id', $postB->id));
        $this->assertTrue($posts->contains('id', $postC->id));
        $this->assertTrue($posts->contains('id', $postD->id));
        $this->assertFalse($posts->contains('id', $postE->id));
    }

    protected function makeRequestWithSearch(array $search): Request
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('GET', '/api/tags', [ControllerStub::class, 'index']);
            }
        );
        $request->query->set('search', $search);

        return $request;
    }

    /** @test */
    public function searching_on_relation_fields(): void
    {
        $request = $this->makeRequestWithSearch(
            [
                'value' => 'example',
            ]
        );

        $postAUser = factory(User::class)->create(['name' => 'name example']);
        $postA = factory(Post::class)->create(['user_id' => $postAUser->id]);

        $postBUser = factory(User::class)->create(['name' => 'example name']);
        $postB = factory(Post::class)->create(['user_id' => $postBUser->id]);

        $postCUser = factory(User::class)->create(['name' => 'name with example in the middle']);
        $postC = factory(Post::class)->create(['user_id' => $postCUser->id]);

        $postDUser = factory(User::class)->create(
            ['name' => 'not matching name', 'email' => 'but-matching-email@example.com']
        );
        $postD = factory(Post::class)->create(['user_id' => $postDUser->id]);

        $postEUser = factory(User::class)->create(['name' => 'not matching name', 'email' => 'test@domain.com']);
        $postE = factory(Post::class)->create(['user_id' => $postEUser->id]);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], []),
            new RelationsResolver([], []),
            new SearchBuilder(['user.name', 'user.email'])
        );
        $queryBuilder->applySearchingToQuery($query, $request);

        $posts = $query->get();

        $this->assertCount(4, $posts);
        $this->assertTrue($posts->contains('id', $postA->id));
        $this->assertTrue($posts->contains('id', $postB->id));
        $this->assertTrue($posts->contains('id', $postC->id));
        $this->assertTrue($posts->contains('id', $postD->id));
        $this->assertFalse($posts->contains('id', $postE->id));
    }

    /** @test */
    public function search_query_constraints_are_not_applied_if_descriptor_is_missing_in_request(): void
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('GET', '/api/posts', [ControllerStub::class, 'index']);
            }
        );

        factory(Post::class)->times(3)->create(['title' => 'not matching']);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], []),
            new RelationsResolver([], []),
            new SearchBuilder(['title', 'body'])
        );
        $queryBuilder->applySearchingToQuery($query, $request);

        $posts = $query->get();

        $this->assertCount(3, $posts);
    }

    //TODO: test sorting on different relation types

    /** @test */
    public function default_sorting_based_on_model_fields(): void
    {
        $request = $this->makeRequestWithSort(
            [
                ['field' => 'title'],
            ]
        );

        $postA = factory(Post::class)->create(['title' => 'post A']);
        $postB = factory(Post::class)->create(['title' => 'post B']);
        $postC = factory(Post::class)->create(['title' => 'post C']);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], [], ['title']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applySortingToQuery($query, $request);

        $posts = $query->get();

        $this->assertEquals($postA->id, $posts[0]->id);
        $this->assertEquals($postB->id, $posts[1]->id);
        $this->assertEquals($postC->id, $posts[2]->id);
    }

    protected function makeRequestWithSort(array $sort): Request
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('GET', '/api/tags', [ControllerStub::class, 'index']);
            }
        );
        $request->query->set('sort', $sort);

        return $request;
    }

    /** @test */
    public function desc_sorting_based_on_model_fields(): void
    {
        $request = $this->makeRequestWithSort(
            [
                ['field' => 'title', 'direction' => 'desc'],
            ]
        );

        $postA = factory(Post::class)->create(['title' => 'post A']);
        $postB = factory(Post::class)->create(['title' => 'post B']);
        $postC = factory(Post::class)->create(['title' => 'post C']);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], [], ['title']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applySortingToQuery($query, $request);

        $posts = $query->get();

        $this->assertEquals($postC->id, $posts[0]->id);
        $this->assertEquals($postB->id, $posts[1]->id);
        $this->assertEquals($postA->id, $posts[2]->id);
    }

    /** @test */
    public function default_sorting_based_on_relation_fields(): void
    {
        $request = $this->makeRequestWithSort(
            [
                ['field' => 'user.name'],
            ]
        );

        $postAUser = factory(User::class)->create(['name' => 'user A']);
        $postA = factory(Post::class)->create(['user_id' => $postAUser->id]);

        $postBUser = factory(User::class)->create(['name' => 'user B']);
        $postB = factory(Post::class)->create(['user_id' => $postBUser->id]);

        $postCUser = factory(User::class)->create(['name' => 'user C']);
        $postC = factory(Post::class)->create(['user_id' => $postCUser->id]);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], [], ['user.name']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applySortingToQuery($query, $request);

        $posts = $query->get();

        $this->assertEquals($postA->id, $posts[0]->id);
        $this->assertEquals($postB->id, $posts[1]->id);
        $this->assertEquals($postC->id, $posts[2]->id);
    }

    /** @test */
    public function desc_sorting_based_on_relation_fields(): void
    {
        $request = $this->makeRequestWithSort(
            [
                ['field' => 'user.name', 'direction' => 'desc'],
            ]
        );

        $postAUser = factory(User::class)->create(['name' => 'user A']);
        $postA = factory(Post::class)->create(['user_id' => $postAUser->id]);

        $postBUser = factory(User::class)->create(['name' => 'user B']);
        $postB = factory(Post::class)->create(['user_id' => $postBUser->id]);

        $postCUser = factory(User::class)->create(['name' => 'user C']);
        $postC = factory(Post::class)->create(['user_id' => $postCUser->id]);

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], [], ['user.name']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applySortingToQuery($query, $request);

        $posts = $query->get();

        $this->assertEquals($postC->id, $posts[0]->id);
        $this->assertEquals($postB->id, $posts[1]->id);
        $this->assertEquals($postA->id, $posts[2]->id);
    }

    /** @test */
    public function sorting_based_on_nested_relation_fields(): void
    {
        $request = $this->makeRequestWithSort(
            [
                ['field' => 'post.user.name'],
            ]
        );

        $userA = factory(User::class)->create(['name' => 'user A']);
        $userB = factory(User::class)->create(['name' => 'user B']);
        $userC = factory(User::class)->create(['name' => 'user C']);

        $postC = factory(Post::class)->create(['user_id' => $userC->id]);
        $postA = factory(Post::class)->create(['user_id' => $userA->id]);
        $postB = factory(Post::class)->create(['user_id' => $userB->id]);

        $postMetaC = factory(PostMeta::class)->create(['post_id' => $postC->id]);
        $postMetaA = factory(PostMeta::class)->create(['post_id' => $postA->id]);
        $postMetaB = factory(PostMeta::class)->create(['post_id' => $postB->id]);

        $query = PostMeta::query();

        $queryBuilder = new QueryBuilder(
            PostMeta::class,
            new ParamsValidator([], [], ['post.user.name']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applySortingToQuery($query, $request);

        $this->assertSame([$postMetaA->id, $postMetaB->id, $postMetaC->id], $query->pluck('id')->all());
    }

    /** @test */
    public function sorting_based_on_has_one_through_relation_fields(): void
    {
        $request = $this->makeRequestWithSort(
            [
                ['field' => 'user.name'],
            ]
        );

        $userA = factory(User::class)->create(['name' => 'user A']);
        $userB = factory(User::class)->create(['name' => 'user B']);
        $userC = factory(User::class)->create(['name' => 'user C']);

        $postC = factory(Post::class)->create(['user_id' => $userC->id]);
        $postA = factory(Post::class)->create(['user_id' => $userA->id]);
        $postB = factory(Post::class)->create(['user_id' => $userB->id]);

        $postMetaC = factory(PostMeta::class)->create(['post_id' => $postC->id]);
        $postMetaA = factory(PostMeta::class)->create(['post_id' => $postA->id]);
        $postMetaB = factory(PostMeta::class)->create(['post_id' => $postB->id]);

        $query = StubPostMeta::query();

        $queryBuilder = new QueryBuilder(
            StubPostMeta::class,
            new ParamsValidator([], [], ['user.name']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applySortingToQuery($query, $request);

        $this->assertSame([$postMetaA->id, $postMetaB->id, $postMetaC->id], $query->pluck('id')->all());
    }

    /** @test */
    public function applying_query_aggregates_on_fields_with_underscores(): void
    {
        $request = Request::create('/api/users', 'GET', ['with_max' => 'posts.tracking_id']);

        $user = factory(User::class)->create();
        factory(Post::class)->create(['user_id' => $user->id, 'tracking_id' => 3]);
        factory(Post::class)->create(['user_id' => $user->id, 'tracking_id' => 7]);

        $query = User::query()->whereKey($user->id);

        $queryBuilder = new QueryBuilder(
            User::class,
            new ParamsValidator([], [], [], ['posts.tracking_id']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applyAggregatesToQuery($query, $request);

        $this->assertEquals(7, $query->first()->posts_max_tracking_id);
    }

    /** @test */
    public function applying_multiple_query_aggregates_of_the_same_type(): void
    {
        $request = Request::create('/api/users', 'GET', ['with_max' => 'posts.stars,posts.position']);

        $user = factory(User::class)->create();
        factory(Post::class)->create(['user_id' => $user->id, 'stars' => 2, 'position' => 9]);
        factory(Post::class)->create(['user_id' => $user->id, 'stars' => 5, 'position' => 4]);

        $query = User::query()->whereKey($user->id);

        $queryBuilder = new QueryBuilder(
            User::class,
            new ParamsValidator([], [], [], ['posts.stars', 'posts.position']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applyAggregatesToQuery($query, $request);

        $user = $query->first();

        $this->assertEquals(5, $user->posts_max_stars);
        $this->assertEquals(9, $user->posts_max_position);
    }

    /** @test */
    public function soft_deletes_query_constraints_are_not_applied_if_model_is_not_soft_deletable(): void
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('GET', '/api/teams', [ControllerStub::class, 'index']);
            }
        );

        $queryMock = Mockery::mock(Team::query())->makePartial();
        $queryMock->shouldNotReceive('withTrashed');
        $queryMock->shouldNotReceive('onlyTrashed');

        $queryBuilder = new QueryBuilder(
            Team::class,
            new ParamsValidator([], []),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );

        $this->assertFalse($queryBuilder->applySoftDeletesToQuery($queryMock, $request));
    }

    /** @test */
    public function trashed_models_are_returned_when_requested(): void
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('GET', '/api/posts', [ControllerStub::class, 'index']);
            }
        );
        $request->query->set('with_trashed', true);

        $post = factory(Post::class)->create();
        $softDeletedPost = factory(Post::class)->state('trashed')->create();

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], []),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $this->assertTrue($queryBuilder->applySoftDeletesToQuery($query, $request));

        $posts = $query->get();

        $this->assertCount(2, $posts);
        $this->assertTrue($posts->contains('id', $post->id));
        $this->assertTrue($posts->contains('id', $softDeletedPost->id));
    }

    /** @test */
    public function only_trashed_models_are_returned_when_requested(): void
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('GET', '/api/posts', [ControllerStub::class, 'index']);
            }
        );
        $request->query->set('only_trashed', true);

        $post = factory(Post::class)->create();
        $softDeletedPost = factory(Post::class)->state('trashed')->create();

        $query = Post::query();

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], []),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $this->assertTrue($queryBuilder->applySoftDeletesToQuery($query, $request));

        $posts = $query->get();

        $this->assertCount(1, $posts);
        $this->assertFalse($posts->contains('id', $post->id));
        $this->assertTrue($posts->contains('id', $softDeletedPost->id));
    }

    /** @test */
    public function applying_filters_with_or_type_does_not_bypass_other_constraints(): void
    {
        $request = new Request();
        $request->setRouteResolver(
            function () {
                return new Route('POST', '/api/posts', [ControllerStub::class, 'search']);
            }
        );
        $request->query->set(
            'filters',
            [
                ['field' => 'title', 'operator' => '=', 'value' => 'post A'],
                ['type' => 'or', 'field' => 'title', 'operator' => '=', 'value' => 'post B'],
            ]
        );

        $postA = factory(Post::class)->create(['title' => 'post A', 'stars' => 5, 'body' => 'visible']);
        factory(Post::class)->create(['title' => 'post A', 'stars' => 5, 'body' => 'hidden']);
        factory(Post::class)->create(['title' => 'post B', 'stars' => 1, 'body' => 'visible']);

        $query = Post::query()->where('stars', 5);

        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator([], ['title']),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );
        $queryBuilder->applyFiltersToQuery($query, $request);
        $query->where('body', 'visible');

        $this->assertSame([$postA->id], $query->pluck('id')->all());
    }

    /** @test */
    public function resolving_relation_model_class_ignores_model_methods(): void
    {
        $queryBuilder = new QueryBuilder(
            Post::class,
            new ParamsValidator(),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );

        $this->assertSame(User::class, $queryBuilder->getRelationModelClass('user'));
        $this->assertSame(MorphTo::class, $queryBuilder->getRelationModelClass('comments.commentable.user'));
        $this->assertNull($queryBuilder->getRelationModelClass('truncate'));
        $this->assertNull($queryBuilder->getRelationModelClass('restore'));
        $this->assertNull($queryBuilder->getRelationModelClass('user.save'));
        $this->assertNull($queryBuilder->getRelationModelClass('comments.truncate'));
        $this->assertNull($queryBuilder->getRelationModelClass('comments.commentable.truncate'));
        $this->assertNull($queryBuilder->getRelationModelClass('comments.commentable.truncate:id'));
    }

    /** @test */
    public function resolving_relation_model_class_ignores_static_model_methods(): void
    {
        $queryBuilder = new QueryBuilder(
            StubModel::class,
            new ParamsValidator(),
            new RelationsResolver([], []),
            new SearchBuilder([])
        );

        $this->assertNull($queryBuilder->getRelationModelClass('removeAllFromSearch'));
    }
}
