<?php

namespace Orion\Drivers\Standard;

use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\RelationNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Orion\Http\Requests\Request;
use ReflectionMethod;
use ReflectionNamedType;

class RelationsResolver implements \Orion\Contracts\RelationsResolver
{
    protected const MODEL_CLASSES = [
        Model::class,
        SoftDeletes::class,
        Prunable::class,
        MassPrunable::class,
        MustVerifyEmail::class,
    ];

    protected const BUILDER_CLASSES = [
        EloquentBuilder::class,
        QueryBuilder::class,
    ];

    /**
     * @var array
     */
    private $includableRelations;

    /**
     * @var array
     */
    private $alwaysIncludedRelations;

    /**
     * @inheritDoc
     */
    public function __construct(array $includableRelations, array $alwaysIncludedRelations)
    {
        $this->includableRelations = $includableRelations;
        $this->alwaysIncludedRelations = $alwaysIncludedRelations;
    }

    /**
     * Build the list of relations allowed to be included together with a resource based on the "include" query parameter.
     *
     * @param Request $request
     * @return array
     */
    public function requestedRelations(Request $request): array
    {
        $requestedIncludesQuery = collect(explode(',', $request->query('include', '')));
        $requestedIncludesBody = collect($request->input('includes', []))->pluck('relation');

        $requestedIncludes = $requestedIncludesQuery
            ->merge($requestedIncludesBody)
            ->merge($this->alwaysIncludedRelations)
            ->unique()->filter()->all();

        $allowedIncludes = array_unique(
            array_merge($this->includableRelations, $this->alwaysIncludedRelations)
        );

        $validatedIncludes = [];

        foreach ($requestedIncludes as $requestedInclude) {
            if (in_array($requestedInclude, $allowedIncludes, true)) {
                $validatedIncludes[] = $requestedInclude;
            }

            if (strpos($requestedInclude, '.') !== false) {
                $relations = explode('.', $requestedInclude);
                $relationMatcher = '';

                foreach ($relations as $relation) {
                    $relationMatcher .= "{$relation}.";

                    if (in_array("{$relationMatcher}*", $allowedIncludes, true)) {
                        $validatedIncludes[] = $requestedInclude;
                    }
                }
            } elseif (in_array('*', $allowedIncludes, true)) {
                $validatedIncludes[] = $requestedInclude;
            }
        }

        return $validatedIncludes;
    }

    public function relationInstanceFromParamConstraint(string $resourceModelClass, string $paramConstraint): Relation
    {
        $resourceModel = new $resourceModelClass();
        $relationPath = $this->relationFromParamConstraint($paramConstraint);

        if (!$this->isRelationPath($resourceModel, $relationPath)) {
            throw RelationNotFoundException::make($resourceModel, $relationPath);
        }

        do {
            $relationName = $this->rootRelationFromParamConstraint($paramConstraint);
            $paramConstraint = substr($paramConstraint, strlen($relationName) + 1);

            $relation = $resourceModel->{$relationName}();

            if (in_array(get_class($relation), [MorphTo::class, MorphMany::class, MorphToMany::class, MorphOne::class])) {
                break;
            }

            $resourceModel = $relation->getModel();
        } while (str_contains($paramConstraint, '.'));

        return $relation;
    }

    /**
     * Determine whether every part of the given relation path is a relation.
     *
     * @param Model $resourceModel
     * @param string $relationPath
     * @return bool
     */
    protected function isRelationPath(Model $resourceModel, string $relationPath): bool
    {
        $relation = null;

        foreach (explode('.', $relationPath) as $relationName) {
            if ($relation instanceof MorphTo) {
                if (!preg_match('/^\w+$/Du', $relationName)
                    || $this->isMethodOf(array_merge(static::MODEL_CLASSES, static::BUILDER_CLASSES), $relationName)) {
                    return false;
                }

                continue;
            }

            if (!$this->isRelation($resourceModel, $relationName)) {
                return false;
            }

            $relation = $resourceModel->{$relationName}();

            if (!$relation instanceof Relation) {
                return false;
            }

            $resourceModel = $relation->getModel();
        }

        return true;
    }

    /**
     * Determine whether the given name is a relation and not any other method of the model.
     *
     * @param Model $resourceModel
     * @param string $relationName
     * @return bool
     */
    protected function isRelation(Model $resourceModel, string $relationName): bool
    {
        if ($this->isMethodOf(static::MODEL_CLASSES, $relationName)) {
            return false;
        }

        if (method_exists($resourceModel, $relationName)) {
            $method = new ReflectionMethod($resourceModel, $relationName);

            if ($method->isStatic()) {
                return false;
            }

            $returnType = $method->getReturnType();

            if ($returnType instanceof ReflectionNamedType
                && !in_array($returnType->getName(), ['mixed', 'object'], true)
                && !is_a($returnType->getName(), Relation::class, true)
                && !is_a(Relation::class, $returnType->getName(), true)) {
                return false;
            }
        }

        if ((float) app()->version() >= 8.0) {
            return $resourceModel->isRelation($relationName);
        }

        return method_exists($resourceModel, $relationName);
    }

    /**
     * Determine whether any of the given classes has the given method.
     *
     * @param array $classes
     * @param string $method
     * @return bool
     */
    protected function isMethodOf(array $classes, string $method): bool
    {
        return collect($classes)->contains(function ($class) use ($method) {
            return method_exists($class, $method);
        });
    }

    /**
     * Resolves relation name from the given param constraint.
     *
     * @param string $paramConstraint
     * @return string
     */
    public function rootRelationFromParamConstraint(string $paramConstraint): string
    {
        return Arr::first(explode('.', $paramConstraint));
    }

    /**
     * Resolves relation name from the given param constraint.
     *
     * @param string $paramConstraint
     * @return string
     */
    public function relationFromParamConstraint(string $paramConstraint): string
    {
        $paramConstraintParts = explode('.', $paramConstraint);

        return implode('.', array_slice($paramConstraintParts, 0, count($paramConstraintParts) - 1));
    }

    /**
     * Resolves relation field from the given param constraint.
     *
     * @param string $paramConstraint
     * @return string
     */
    public function relationFieldFromParamConstraint(string $paramConstraint): string
    {
        return Arr::last(explode('.', $paramConstraint));
    }

    /**
     * Resolved relation table name from the given relation instance.
     *
     * @param Relation $relationInstance
     * @return string
     */
    public function relationTableFromRelationInstance(Relation $relationInstance): string
    {
        return $relationInstance->getModel()->getTable();
    }

    /**
     * Resolves relation foreign key from the given relation instance.
     *
     * @param Relation $relationInstance
     * @return string
     */
    public function relationForeignKeyFromRelationInstance(Relation $relationInstance): string
    {
        $laravelVersion = (float) app()->version();

        return $laravelVersion > 5.7 || get_class(
            $relationInstance
        ) === HasOne::class ? $relationInstance->getQualifiedForeignKeyName(
        ) : $relationInstance->getQualifiedForeignKey();
    }

    /**
     * Retrieve a fully-qualified field name of the given relation.
     *
     * @param Relation $relation
     * @param string $field
     * @return string
     */
    public function getQualifiedRelationFieldName(Relation $relation, string $field): string
    {
        if (in_array(get_class($relation), [MorphTo::class, MorphMany::class, MorphToMany::class, MorphOne::class])) {
            return $field;
        }

        $table = $relation->getModel()->getTable();

        return "{$table}.{$field}";
    }

    /**
     * Resolves relation local key from the given relation instance.
     *
     * @param Relation $relationInstance
     * @return string
     */
    public function relationLocalKeyFromRelationInstance(Relation $relationInstance): string
    {
        switch (get_class($relationInstance)) {
            case HasOne::class:
            case MorphOne::class:
                return $relationInstance->getParent()->getTable().'.'.$relationInstance->getLocalKeyName();
            case BelongsTo::class:
            case MorphTo::class:
                return $relationInstance->getQualifiedOwnerKeyName();
            default:
                return $relationInstance->getQualifiedLocalKeyName();
        }
    }

    /**
     * Removes loaded relations that were not requested and exposed on the given collection of entities.
     *
     * @param Collection $entities
     * @param array $requestedRelations
     * @param string|null $parentRelation
     * @param bool $normalized
     * @return Collection
     */
    public function guardRelationsForCollection(
        Collection $entities,
        array $requestedRelations,
        ?string $parentRelation = null,
        bool $normalized = false
    ): Collection {
        return $entities->transform(
            function ($entity) use ($requestedRelations, $parentRelation, $normalized) {
                return $this->guardRelations($entity, $requestedRelations, $parentRelation, $normalized);
            }
        );
    }

    /**
     * Removes loaded relations that were not requested and exposed on the given entity.
     *
     * @param Model $entity
     * @param array $requestedRelations
     * @param string|null $parentRelation
     * @param bool $normalized
     * @return Model
     */
    public function guardRelations(
        Model $entity,
        array $requestedRelations,
        ?string $parentRelation = null,
        bool $normalized = false
    ): Model {
        if (!$normalized) {
            $requestedRelations = $this->normalizeRequestedRelations($requestedRelations);
        }

        $relations = $entity->getRelations();
        ksort($relations);

        foreach ($relations as $relationName => $relation) {
            if ($relationName === 'pivot' || $relationName === $parentRelation) {
                continue;
            }

            if (!array_key_exists($relationName, $requestedRelations)) {
                unset($relations[$relationName]);
            } elseif ($relation !== null) {
                if ($relation instanceof Model) {
                    $relation = $this->guardRelations(
                        $relation,
                        $requestedRelations[$relationName],
                        $relationName,
                        true
                    );
                } else {
                    $relation = $this->guardRelationsForCollection(
                        $relation,
                        $requestedRelations[$relationName],
                        $relationName,
                        true
                    );
                }
            }
        }

        $entity->setRelations($relations);

        return $entity;
    }

    protected function normalizeRequestedRelations(array $requestedRelations): array
    {
        $normalizedRelations = [];

        foreach ($requestedRelations as $requestedRelation) {
            if (($firstDotIndex = strpos($requestedRelation, '.')) !== false) {
                $parentOfNestedRelation = Arr::first(explode('.', $requestedRelation));
                $nestedRelation = substr($requestedRelation, $firstDotIndex + 1);

                $normalizedNestedRelations = $this->normalizeRequestedRelations([$nestedRelation]);

                $normalizedRelations[$parentOfNestedRelation] = array_merge_recursive(
                    Arr::get($normalizedRelations, $parentOfNestedRelation, []),
                    $normalizedNestedRelations
                );
            } elseif (!array_key_exists($requestedRelation, $normalizedRelations)) {
                $normalizedRelations[$requestedRelation] = [];
            }
        }

        return $normalizedRelations;
    }
}
