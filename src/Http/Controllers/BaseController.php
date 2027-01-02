<?php

declare(strict_types=1);

namespace Orion\Http\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Orion\Concerns\BuildsResponses;
use Orion\Concerns\HandlesAuthorization;
use Orion\Concerns\HandlesRouteDiscovery;
use Orion\Concerns\HandlesTransactions;
use Orion\Concerns\InteractsWithBatchResources;
use Orion\Concerns\InteractsWithHooks;
use Orion\Concerns\InteractsWithSoftDeletes;
use Orion\Contracts\AppendsResolver;
use Orion\Contracts\ComponentsResolver;
use Orion\Contracts\KeyResolver;
use Orion\Contracts\Paginator;
use Orion\Contracts\ParamsValidator;
use Orion\Contracts\QueryBuilder;
use Orion\Contracts\RelationsResolver;
use Orion\Contracts\SearchBuilder;
use Orion\Exceptions\BindingException;
use Orion\Http\Requests\Request;
use Orion\Repositories\BaseRepository;

abstract class BaseController extends \Illuminate\Routing\Controller
{
    use AuthorizesRequests,
        DispatchesJobs,
        ValidatesRequests,
        HandlesAuthorization,
        InteractsWithHooks,
        InteractsWithSoftDeletes,
        InteractsWithBatchResources,
        BuildsResponses,
        HandlesRouteDiscovery,
        HandlesTransactions;

    abstract public function model(): string;

    protected ?string $repository = null;

    protected ?string $request = null;

    protected ?string $policy = null;

    protected ?string $resource = null;

    protected ?string $collectionResource = null;

    /**
     * @var string $searchStrategy
     */
    protected $searchStrategy = 'like';

    /**
     * @var ComponentsResolver $componentsResolver
     */
    protected ComponentsResolver $componentsResolver;

    /**
     * @var ParamsValidator $paramsValidator
     */
    protected ParamsValidator $paramsValidator;

    /**
     * @var RelationsResolver $relationsResolver
     */
    protected RelationsResolver $relationsResolver;

    /**
     * @var AppendsResolver $appendsResolver
     */
    protected AppendsResolver $appendsResolver;

    /**
     * @var KeyResolver $keyResolver
     */
    protected $keyResolver;

    /**
     * @var Paginator $paginator
     */
    protected Paginator $paginator;

    /**
     * @var SearchBuilder $searchBuilder
     */
    protected SearchBuilder $searchBuilder;

    /**
     * @var QueryBuilder $queryBuilder
     */
    protected QueryBuilder $queryBuilder;

    /**
     * @var BaseRepository $repositoryInstance
     */
    protected BaseRepository $repositoryInstance;

    /**
     * Controller constructor.
     *
     * @throws BindingException
     */
    public function __construct()
    {
        $this->componentsResolver = App::makeWith(
            ComponentsResolver::class,
            [
                'resourceModelClass' => $this->resolveResourceModelClass(),
            ]
        );
        $this->relationsResolver = App::makeWith(
            RelationsResolver::class,
            [
                'includableRelations' => $this->includes(),
                'alwaysIncludedRelations' => $this->alwaysIncludes(),
            ]
        );
        $this->paramsValidator = App::makeWith(
            ParamsValidator::class,
            [
                'exposedScopes' => $this->exposedScopes(),
                'filterableBy' => $this->filterableBy(),
                'sortableBy' => $this->sortableBy(),
                'aggregatableBy' => $this->aggregates(),
                'includableBy' => array_merge($this->includes(), $this->alwaysIncludes()),
                'resourceModelClass' => $this->resolveResourceModelClass(),
                'relationsResolver' => $this->relationsResolver,
            ]
        );
        $this->appendsResolver = App::makeWith(
            AppendsResolver::class,
            [
                'appends' => $this->appends(),
                'alwaysAppends' => $this->alwaysAppends(),
            ]
        );
        $this->paginator = App::makeWith(
            Paginator::class,
            [
                'defaultLimit' => $this->limit(),
                'maxLimit' => $this->maxLimit(),
            ]
        );
        $this->searchBuilder = App::makeWith(
            SearchBuilder::class,
            [
                'searchableBy' => $this->searchableBy(),
                'strategy' => $this->searchStrategy(),
            ]
        );
        $this->queryBuilder = App::makeWith(
            QueryBuilder::class,
            [
                'resourceModelClass' => $this->model(),
                'paramsValidator' => $this->paramsValidator,
                'relationsResolver' => $this->relationsResolver,
                'searchBuilder' => $this->searchBuilder,
                'intermediateMode' => $this instanceof RelationController,
            ]
        );
        $this->keyResolver = App::make(KeyResolver::class);

        $this->resolveComponents();
        $this->bindComponents();
        $this->instantiateComponents();
    }

    /**
     * Retrieves model related to resource.
     *
     * @return string
     */
    abstract public function resolveResourceModelClass(): string;

    /**
     * Retrieves the query builder used to query the end-resource.
     *
     * @return QueryBuilder
     */
    abstract public function getResourceQueryBuilder(): QueryBuilder;

    /**
     * The list of available query scopes.
     *
     * @return array
     */
    public function exposedScopes(): array
    {
        return [];
    }

    /**
     * The attributes that are used for filtering.
     *
     * @return array
     */
    public function filterableBy(): array
    {
        return [];
    }

    /**
     * The relations that are allowed to be aggregated with a resource.
     *
     * @return array
     */
    public function aggregates(): array
    {
        return [];
    }

    /**
     * The attributes from filterableBy method that have "scoped"
     * filter options included in the response.
     *
     * @return array
     */
    public function scopedFilters(): array
    {
        return [];
    }

    /**
     * The attributes that are used for sorting.
     *
     * @return array
     */
    public function sortableBy(): array
    {
        return [];
    }

    /**
     * The relations that are allowed to be included together with a resource.
     *
     * @return array
     */
    public function includes(): array
    {
        return [];
    }

    /**
     * The relations that are always included together with a resource.
     *
     * @return array
     */
    public function alwaysIncludes(): array
    {
        return [];
    }

    /**
     * The attributes that are appended to a resource.
     *
     * @return array
     */
    public function appends(): array
    {
        return [];
    }

    /**
     * The attributes that are always appended to a resource.
     *
     * @return array
     */
    public function alwaysAppends(): array
    {
        return [];
    }

    /**
     * Default pagination limit.
     *
     * @return int
     */
    public function limit(): int
    {
        return 15;
    }

    /**
     * Max pagination limit.
     *
     * @return int|null
     */
    public function maxLimit(): ?int
    {
        return null;
    }

    /**
     * The attributes that are used for searching.
     *
     * @return array
     */
    public function searchableBy(): array
    {
        return [];
    }

    /**
     * Strategy used by the search operation.
     *
     * Supported values: like, fulltext.
     *
     * @return string
     */
    public function searchStrategy(): string
    {
        return $this->searchStrategy;
    }

    /**
     * Resolves request, resource and collection resource classes.
     */
    protected function resolveComponents(): void
    {
        if (!$this->repository) {
            $this->setRepository($this->componentsResolver->resolveRepositoryClass());
        }

        if (!$this->request) {
            $this->setRequest($this->componentsResolver->resolveRequestClass());
        }

        if (!$this->resource) {
            $this->setResource($this->componentsResolver->resolveResourceClass());
        }

        if (!$this->collectionResource) {
            $this->setCollectionResource($this->componentsResolver->resolveCollectionResourceClass());
        }
    }

    /**
     * Binds resolved request class to the container.
     */
    protected function bindComponents(): void
    {
        $this->componentsResolver->bindRequestClass($this->getRequest());
    }

    protected function instantiateComponents(): void
    {
        $this->repositoryInstance = $this->componentsResolver->instantiateRepository($this->getRepository());
    }

    /**
     * @return string
     */
    public function getRepository(): string
    {
        return $this->repository;
    }

    /**
     * @param string $repositoryClass
     * @return $this
     */
    public function setRepository(string $repositoryClass): self
    {
        $this->repository = $repositoryClass;

        return $this;
    }

    /**
     * @return string
     */
    public function getRequest(): string
    {
        return $this->request;
    }

    /**
     * @param string $requestClass
     * @return $this
     */
    public function setRequest(string $requestClass): self
    {
        $this->request = $requestClass;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getPolicy(): ?string
    {
        return $this->policy;
    }

    /**
     * @param string $policy
     * @return $this
     */
    public function setPolicy(string $policy): self
    {
        $this->policy = $policy;

        return $this;
    }

    /**
     * Authorize a given action for the current user.
     *
     * @param string $ability
     * @param array $arguments
     * @return Response
     * @throws AuthorizationException
     * @throws BindingResolutionException
     */
    public function authorize(string $ability, $arguments = [])
    {
        if (!$this->authorizationRequired()) {
            return $this->authorized();
        }

        $user = $this->resolveUser();

        return $this->authorizeForUser($user, $ability, $arguments);
    }

    /**
     * Authorize a given action for a user.
     *
     * @param Authenticatable|mixed $user
     * @param mixed $ability
     * @param mixed|array $arguments
     * @return Response
     * @throws AuthorizationException
     */
    public function authorizeForUser($user, $ability, $arguments = [])
    {
        [$ability, $arguments] = $this->parseAbilityAndArguments($ability, $arguments);

        return $this->resolveGate($user)->authorize($ability, $arguments);
    }

    /**
     * Resolves the gate for the given user with the policy of the controller.
     *
     * @param Authenticatable|mixed $user
     * @return Gate
     */
    protected function resolveGate($user): Gate
    {
        $gate = app(Gate::class)->forUser($user);

        if ($policy = $this->getPolicy()) {
            $gate->policy($this->resolveResourceModelClass(), $policy);
        }

        return $gate;
    }

    /**
     * Retrieves currently authenticated user based on the guard.
     *
     * @return Authenticatable|null
     */
    public function resolveUser()
    {
        return Auth::guard(config('orion.auth.guard', 'api'))->user();
    }

    /**
     * @return string
     */
    public function getResource(): string
    {
        return $this->resource;
    }

    /**
     * @param string $resourceClass
     * @return $this
     */
    public function setResource(string $resourceClass): self
    {
        $this->resource = $resourceClass;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getCollectionResource(): ?string
    {
        return $this->collectionResource;
    }

    /**
     * @param string|null $collectionResourceClass
     * @return $this
     */
    public function setCollectionResource(?string $collectionResourceClass): self
    {
        $this->collectionResource = $collectionResourceClass;

        return $this;
    }

    /**
     * @return ComponentsResolver
     */
    public function getComponentsResolver(): ComponentsResolver
    {
        return $this->componentsResolver;
    }

    /**
     * @param ComponentsResolver $componentsResolver
     * @return $this
     */
    public function setComponentsResolver(ComponentsResolver $componentsResolver): self
    {
        $this->componentsResolver = $componentsResolver;

        return $this;
    }

    /**
     * @return ParamsValidator
     */
    public function getParamsValidator(): ParamsValidator
    {
        return $this->paramsValidator;
    }

    /**
     * @param ParamsValidator $paramsValidator
     * @return $this
     */
    public function setParamsValidator(ParamsValidator $paramsValidator): self
    {
        $this->paramsValidator = $paramsValidator;

        return $this;
    }

    /**
     * @return RelationsResolver
     */
    public function getRelationsResolver(): RelationsResolver
    {
        return $this->relationsResolver;
    }

    /**
     * @param RelationsResolver $relationsResolver
     * @return $this
     */
    public function setRelationsResolver(RelationsResolver $relationsResolver): self
    {
        $this->relationsResolver = $relationsResolver;

        return $this;
    }

    /**
     * @return AppendsResolver
     */
    public function getAppendsResolver(): AppendsResolver
    {
        return $this->appendsResolver;
    }

    /**
     * @param AppendsResolver $appendsResolver
     * @return $this
     */
    public function setAppendsResolver(AppendsResolver $appendsResolver): self
    {
        $this->appendsResolver = $appendsResolver;

        return $this;
    }

    /**
     * @return KeyResolver
     */
    public function getKeyResolver(): KeyResolver
    {
        return $this->keyResolver;
    }

    /**
     * @param KeyResolver $keyResolver
     * @return $this
     */
    public function setKeyResolver(KeyResolver $keyResolver): self
    {
        $this->keyResolver = $keyResolver;

        return $this;
    }

    /**
     * @return Paginator
     */
    public function getPaginator(): Paginator
    {
        return $this->paginator;
    }

    /**
     * @param Paginator $paginator
     * @return $this
     */
    public function setPaginator(Paginator $paginator): self
    {
        $this->paginator = $paginator;

        return $this;
    }

    /**
     * @return SearchBuilder
     */
    public function getSearchBuilder(): SearchBuilder
    {
        return $this->searchBuilder;
    }

    /**
     * @param SearchBuilder $searchBuilder
     * @return $this
     */
    public function setSearchBuilder(SearchBuilder $searchBuilder): self
    {
        $this->searchBuilder = $searchBuilder;

        return $this;
    }

    /**
     * @return QueryBuilder
     */
    public function getQueryBuilder(): QueryBuilder
    {
        return $this->queryBuilder;
    }

    /**
     * @param QueryBuilder $queryBuilder
     * @return $this
     */
    public function setQueryBuilder(QueryBuilder $queryBuilder): self
    {
        $this->queryBuilder = $queryBuilder;

        return $this;
    }

    /**
     * Creates new Eloquent query builder of the model.
     *
     * @return Builder
     */
    public function newModelQuery(): Builder
    {
        return $this->model()::query();
    }

    /**
     * Get the map of resource methods to ability names.
     *
     * @return array
     */
    protected function resourceAbilityMap(): array
    {
        return [
            'index' => 'viewAny',
            'show' => 'view',
            'create' => 'create',
            'store' => 'create',
            'edit' => 'update',
            'update' => 'update',
            'forceDelete' => 'forceDelete',
            'delete' => 'delete',
            'restore' => 'restore',
        ];
    }

    protected function resolveAbility(string $method): string
    {
        return $this->resourceAbilityMap()[$method] ?? $method;
    }

    /**
     * A qualified name of the field used to fetch a resource from the database.
     *
     * @return string
     */
    protected function resolveQualifiedKeyName(): string
    {
        $resourceModelClass = $this->resolveResourceModelClass();
        return (new $resourceModelClass)->qualifyColumn($this->keyName());
    }

    protected function resolveQualifiedFieldName(string $field): string
    {
        $resourceModelClass = $this->resolveResourceModelClass();
        return (new $resourceModelClass)->qualifyColumn($field);
    }

    protected function resolveQualifiedRelationFieldName(string $relation, string $field): string
    {
        $resourceModelClass = $this->resolveResourceModelClass();
        return (new $resourceModelClass)::{$relation}()->qualifyColumn($field);
    }

    /**
     * The name of the field used to fetch a resource from the database.
     *
     * @return string
     */
    protected function keyName(): string
    {
        $resourceModelClass = $this->resolveResourceModelClass();

        return (new $resourceModelClass)->getKeyName();
    }

    /**
     * Determine whether pagination is enabled or not.
     *
     * @param Request $request
     * @param int $paginationLimit
     * @return bool
     * @throws BindingResolutionException
     */
    protected function shouldPaginate(Request $request, int $paginationLimit): bool
    {
        if (property_exists($this, 'paginationDisabled')) {
            return !$this->paginationDisabled;
        }

        if (app()->bound('orion.paginationEnabled')) {
            return app()->make('orion.paginationEnabled');
        }

        return true;
    }

    /**
     * Retrieves data from the request
     *
     * @param Request $request
     * @param string|null $key
     * @param null $default
     * @return mixed
     */
    protected function retrieve(Request $request, ?string $key = null, $default = null)
    {
        if (!config('orion.use_validated')) {
            return $key ? $request->input($key, $default) : $request->all();
        }

        if (!$key) {
            return $request->validated();
        }

        return Arr::get($request->safe([$key]), $key, $default);
    }
}
