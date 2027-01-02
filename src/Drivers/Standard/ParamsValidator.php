<?php

declare(strict_types=1);

namespace Orion\Drivers\Standard;

use Illuminate\Support\Facades\Validator;
use Orion\Contracts\RelationsResolver;
use Orion\Exceptions\MaxNestedDepthExceededException;
use Orion\Http\Requests\Request;
use Orion\Http\Rules\SortableField;
use Orion\Http\Rules\WhitelistedField;
use Orion\Http\Rules\WhitelistedQueryFields;

class ParamsValidator implements \Orion\Contracts\ParamsValidator
{
    /**
     * @var string[]
     */
    private array $exposedScopes;

    /**
     * @var string[]
     */
    private array $filterableBy;

    /**
     * @var string[]
     */
    private array $sortableBy;

    /**
     * @var array string[]
     */
    private array $aggregatableBy;

    /**
     * @var string[]
     */
    private array $includableBy;

    /**
     * @var string|null
     */
    protected ?string $resourceModelClass;

    /**
     * @var RelationsResolver|null
     */
    protected ?RelationsResolver $relationsResolver;

    /**
     * @inheritDoc
     */
    public function __construct(
        array $exposedScopes = [],
        array $filterableBy = [],
        array $sortableBy = [],
        array $aggregatableBy = [],
        array $includableBy = [],
        ?string $resourceModelClass = null,
        ?RelationsResolver $relationsResolver = null
    ) {
        $this->exposedScopes = $exposedScopes;
        $this->filterableBy = $filterableBy;
        $this->sortableBy = $sortableBy;
        $this->aggregatableBy = $aggregatableBy;
        $this->includableBy = $includableBy;
        $this->resourceModelClass = $resourceModelClass;
        $this->relationsResolver = $relationsResolver;
    }

    public function validateScopes(Request $request): void
    {
        Validator::make(
            $request->input(),
            [
                'scopes' => ['sometimes', 'array'],
                'scopes.*.name' => ['required_with:scopes', 'in:'.implode(',', $this->exposedScopes)],
                'scopes.*.parameters' => ['sometimes', 'array'],
            ]
        )->validate();
    }

    public function validateFilters(Request $request): void
    {
        $depth = $this->nestedFiltersDepth($request->input('filters', []));

        Validator::make(
            $request->input(),
            array_merge([
                'filters' => ['sometimes', 'array'],
            ], $this->getNestedRules('filters', $depth))
        )->validate();
    }

    public function validateSort(Request $request): void
    {
        Validator::make(
            $request->input(),
            [
                'sort' => ['sometimes', 'array'],
                'sort.*.field' => [
                    'required_with:sort',
                    'regex:/^[\w.\_\-\>]+$/',
                    new WhitelistedField($this->sortableBy, $this->resourceModelClass, $this->relationsResolver),
                    new SortableField($this->resourceModelClass, $this->relationsResolver),
                ],
                'sort.*.direction' => ['sometimes', 'in:asc,desc'],
            ]
        )->validate();
    }

    public function validateSearch(Request $request): void
    {
        Validator::make(
            $request->input(),
            [
                'search' => ['sometimes', 'array'],
                'search.value' => ['string', 'nullable'],
                'search.case_sensitive' => ['bool'],
            ]
        )->validate();
    }

    public function validateAggregators(Request $request): void
    {
        $depth = $this->descriptorFiltersDepth($request->input('aggregates', []));

        Validator::make(
            $request->input(),
            array_merge(
                [
                    'aggregates' => ['sometimes', 'array'],
                    'aggregates.*.relation' => [
                        'required',
                        'regex:/^[\w\_\-\>]+$/',
                    ],
                    'aggregates.*.field' => [
                        'prohibited_if:aggregates.*.type,count',
                        'prohibited_if:aggregates.*.type,exists',
                        'required_if:aggregates.*.type,avg,sum,min,max',
                    ],
                    'aggregates.*.type' => [
                        'required',
                        'in:count,min,max,avg,sum,exists',
                    ],
                    'aggregates.*.filters' => ['sometimes', 'array'],
                ],
                $this->getNestedRules('aggregates.*.filters', $depth)
            )
        )->validate();

        // Here we regroup the "relation" and "field" fields to validate them
        Validator::make(
            [
                'aggregates' =>
                    collect($request->input('aggregates', []))
                        ->map(function ($aggregate) {
                            return ['field' => isset($aggregate['field']) ? "{$aggregate['relation']}.{$aggregate['field']}" : $aggregate['relation']];
                        })->all(),
            ],
            [
                'aggregates.*.field' => new WhitelistedField($this->aggregatableBy, $this->resourceModelClass, $this->relationsResolver),
            ]
        )->validate();

        Validator::make(
            $request->query(),
            [
                'with_count' => [
                    'sometimes',
                    'string',
                    'not_regex:/\\./',
                    new WhitelistedQueryFields($this->aggregatableBy, $this->resourceModelClass, $this->relationsResolver),
                ],
                'with_exists' => [
                    'sometimes',
                    'string',
                    'not_regex:/\\./',
                    new WhitelistedQueryFields($this->aggregatableBy, $this->resourceModelClass, $this->relationsResolver),
                ],
                'with_min' => [
                    'sometimes',
                    'string',
                    'regex:/^\w+\.\w+(,\w+\.\w+)*$/',
                    new WhitelistedQueryFields($this->aggregatableBy, $this->resourceModelClass, $this->relationsResolver),
                ],
                'with_max' => [
                    'sometimes',
                    'string',
                    'regex:/^\w+\.\w+(,\w+\.\w+)*$/',
                    new WhitelistedQueryFields($this->aggregatableBy, $this->resourceModelClass, $this->relationsResolver),
                ],
                'with_avg' => [
                    'sometimes',
                    'string',
                    'regex:/^\w+\.\w+(,\w+\.\w+)*$/',
                    new WhitelistedQueryFields($this->aggregatableBy, $this->resourceModelClass, $this->relationsResolver),
                ],
                'with_sum' => [
                    'sometimes',
                    'string',
                    'regex:/^\w+\.\w+(,\w+\.\w+)*$/',
                    new WhitelistedQueryFields($this->aggregatableBy, $this->resourceModelClass, $this->relationsResolver),
                ],
            ]
        )->validate();
    }

    public function validateIncludes(Request $request): void
    {
        $depth = $this->descriptorFiltersDepth($request->input('includes', []));

        Validator::make(
            $request->input(),
            array_merge(
                [
                    'includes' => ['sometimes', 'array'],
                    'includes.*.relation' => [
                        'required',
                        'regex:/^[\w.\_\-\>]+$/',
                        new WhitelistedField($this->includableBy),
                    ],
                    'includes.*.filters' => ['sometimes', 'array'],
                ],
                $this->getNestedRules('includes.*.filters', $depth)
            )
        )->validate();

        Validator::make(
            $request->query(),
            [
                'include' => ['sometimes', 'string', new WhitelistedQueryFields($this->includableBy)],
            ]
        )->validate();
    }

    /**
     * Get the max depth of nested filters across the given include or aggregate descriptors.
     *
     * @param array $descriptors
     * @return int
     * @throws MaxNestedDepthExceededException
     */
    protected function descriptorFiltersDepth($descriptors): int
    {
        return (int) collect($descriptors)
            ->map(function ($descriptor) {
                $filters = $descriptor['filters'] ?? [];

                return is_array($filters) ? $this->nestedFiltersDepth($filters) : 0;
            })
            ->max();
    }

    /**
     * @throws MaxNestedDepthExceededException
     */
    protected function nestedFiltersDepth($array): int
    {
        $depth = 0;

        foreach ($array as $filterDescriptor) {
            if (!isset($filterDescriptor['nested'])) {
                continue;
            }

            $currentFilterDescriptorDepth = 1 + $this->nestedFiltersDepth($filterDescriptor['nested']);

            if ($depth < $currentFilterDescriptorDepth) {
                $depth = $currentFilterDescriptorDepth;
            }
        }

        $configMaxNestedDepth = config('orion.search.max_nested_depth', 1);

        if ($depth > $configMaxNestedDepth) {
            throw new MaxNestedDepthExceededException(
                422,
                __('Max nested depth :depth is exceeded', ['depth' => $configMaxNestedDepth])
            );
        }

        return $depth;
    }

    /**
     * @param string $prefix
     * @param int $maxDepth
     * @param array $rules
     * @param int $currentDepth
     * @return array
     */
    protected function getNestedRules(string $prefix, int $maxDepth, array $rules = [], int $currentDepth = 1): array
    {
        $rules = array_merge($rules, [
            $prefix.'.*.type' => ['sometimes', 'in:and,or'],
            $prefix.'.*.field' => [
                "required_without:{$prefix}.*.nested",
                'regex:/^[\w.\_\-\>]+$/',
                new WhitelistedField($this->filterableBy, $this->resourceModelClass, $this->relationsResolver),
            ],
            $prefix.'.*.operator' => [
                'sometimes',
                'in:<,<=,>,>=,=,!=,like,not like,ilike,not ilike,in,not in,all in,any in',
            ],
            $prefix.'.*.value' => ["present_with:{$prefix}.*.field", 'nullable'],
            $prefix.'.*.nested' => ['sometimes', 'array',],
        ]);

        if ($maxDepth >= $currentDepth) {
            $rules = array_merge(
                $rules,
                $this->getNestedRules("{$prefix}.*.nested", $maxDepth, $rules, ++$currentDepth)
            );
        }

        return $rules;
    }
}
