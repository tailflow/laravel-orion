<?php

declare(strict_types=1);

namespace Orion\Repositories;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Orion\Concerns\HandlesTransactions;
use Throwable;

abstract class BaseRepository
{
    use HandlesTransactions;

    abstract public function model(): string;

    public function make(array $attributes = []): Model
    {
        $model = $this->getModel();

        return new $model($attributes);
    }

    /**
     * @param array $attributes
     * @param Model|null $entity
     * @return Model
     * @throws Throwable
     */
    public function store(array $attributes, ?Model $entity = null): Model
    {
        $entity = $entity ?? $this->make();

        return $this->transaction(function () use ($entity, $attributes) {
            $this->beforeStore($entity, $attributes)
                ->beforeSave($entity, $attributes)
                ->performFill($entity, $attributes)
                ->performStore($entity)
                ->afterSave($entity)
                ->afterStore($entity);

            return $entity;
        });
    }

    /**
     * @param Model $entity
     * @param array $attributes
     * @return Model
     * @throws Throwable
     */
    public function update(Model $entity, array $attributes): Model
    {
        return $this->transaction(function () use ($entity, $attributes) {
            $this->beforeUpdate($entity, $attributes)
                ->beforeSave($entity, $attributes)
                ->performFill($entity, $attributes)
                ->performUpdate($entity)
                ->afterSave($entity)
                ->afterUpdate($entity);

            return $entity;
        });
    }

    /**
     * @param Model $entity
     * @param bool $force
     * @return Model
     * @throws Throwable
     */
    public function destroy(Model $entity, bool $force = false): Model
    {
        return $this->transaction(function () use ($entity, $force) {
            $this->beforeDestroy($entity, $force)
                ->performDestroy($entity, $force)
                ->afterDestroy($entity);

            return $entity;
        });
    }

    /**
     * @param Model $entity
     * @return Model
     * @throws Throwable
     */
    public function restore(Model $entity): Model
    {
        return $this->transaction(function () use ($entity) {
            $this->beforeRestore($entity)
                ->performRestore($entity)
                ->afterRestore($entity);

            return $entity;
        });
    }

    /**
     * @param Model $entity
     * @param string $relation
     * @param array $resources
     * @param bool $duplicates
     * @return array
     * @throws Throwable
     */
    public function attach(Model $entity, string $relation, array $resources, bool $duplicates = false): array
    {
        return $this->transaction(function () use ($entity, $relation, $resources, $duplicates) {
            $this->beforeAttach($entity, $relation, $resources);

            if ($duplicates) {
                $entity->{$relation}()->attach($resources);

                $result = [
                    'attached' => array_keys($resources),
                ];
            } else {
                $result = $entity->{$relation}()->sync($resources, false);
            }

            $this->afterAttach($entity, $relation, $result);

            return $result;
        });
    }

    /**
     * @param Model $entity
     * @param string $relation
     * @param array $keys
     * @return array
     * @throws Throwable
     */
    public function detach(Model $entity, string $relation, array $keys): array
    {
        return $this->transaction(function () use ($entity, $relation, $keys) {
            $this->beforeDetach($entity, $relation, $keys);

            $entity->{$relation}()->detach($keys);

            $this->afterDetach($entity, $relation, $keys);

            return $keys;
        });
    }

    /**
     * @param Model $entity
     * @param string $relation
     * @param array $resources
     * @param bool $detaching
     * @return array
     * @throws Throwable
     */
    public function sync(Model $entity, string $relation, array $resources, bool $detaching = true): array
    {
        return $this->transaction(function () use ($entity, $relation, $resources, $detaching) {
            $this->beforeSync($entity, $relation, $resources);

            $result = $entity->{$relation}()->sync($resources, $detaching);

            $this->afterSync($entity, $relation, $result);

            return $result;
        });
    }

    /**
     * @param Model $entity
     * @param string $relation
     * @param array $resources
     * @return array
     * @throws Throwable
     */
    public function toggle(Model $entity, string $relation, array $resources): array
    {
        return $this->transaction(function () use ($entity, $relation, $resources) {
            $this->beforeToggle($entity, $relation, $resources);

            $result = $entity->{$relation}()->toggle($resources);

            $this->afterToggle($entity, $relation, $result);

            return $result;
        });
    }

    /**
     * @param Model $entity
     * @param string $relation
     * @param int|string $relatedKey
     * @param array $pivot
     * @return int
     * @throws Throwable
     */
    public function updatePivot(Model $entity, string $relation, int|string $relatedKey, array $pivot): int
    {
        return $this->transaction(function () use ($entity, $relation, $relatedKey, $pivot) {
            $this->beforeUpdatePivot($entity, $relation, $relatedKey, $pivot);

            $result = $entity->{$relation}()->updateExistingPivot($relatedKey, $pivot);

            $this->afterUpdatePivot($entity, $relation, $relatedKey, $pivot);

            return $result;
        });
    }

    protected function performStore(Model $entity): static
    {
        $entity->save();

        return $this;
    }

    protected function performUpdate(Model $entity): static
    {
        $entity->save();

        return $this;
    }

    protected function performFill(Model $entity, array $attributes): static
    {
        $entity->fill(
            Arr::except($attributes, array_keys($entity->getDirty()))
        );

        return $this;
    }

    protected function performDestroy(Model $entity, bool $force): static
    {
        if ($force) {
            $entity->forceDelete();
        } else {
            $entity->delete();
        }

        return $this;
    }

    protected function performRestore(Model $entity): static
    {
        $entity->restore();

        return $this;
    }

    public function beforeStore(Model $entity, array &$attributes): static
    {
        return $this;
    }

    public function beforeUpdate(Model $entity, array &$attributes): static
    {
        return $this;
    }

    public function beforeSave(Model $entity, array &$attributes): static
    {
        return $this;
    }

    public function beforeDestroy(Model $entity, bool $force): static
    {
        return $this;
    }

    public function beforeRestore(Model $entity): static
    {
        return $this;
    }

    public function afterStore(Model $entity): static
    {
        return $this;
    }

    public function afterUpdate(Model $entity): static
    {
        return $this;
    }

    public function afterSave(Model $entity): static
    {
        return $this;
    }

    public function afterDestroy(Model $entity): static
    {
        return $this;
    }

    public function afterRestore(Model $entity): static
    {
        return $this;
    }

    public function beforeAttach(Model $entity, string $relation, array &$resources): static
    {
        return $this;
    }

    public function afterAttach(Model $entity, string $relation, array $result): static
    {
        return $this;
    }

    public function beforeDetach(Model $entity, string $relation, array &$keys): static
    {
        return $this;
    }

    public function afterDetach(Model $entity, string $relation, array $keys): static
    {
        return $this;
    }

    public function beforeSync(Model $entity, string $relation, array &$resources): static
    {
        return $this;
    }

    public function afterSync(Model $entity, string $relation, array $result): static
    {
        return $this;
    }

    public function beforeToggle(Model $entity, string $relation, array &$resources): static
    {
        return $this;
    }

    public function afterToggle(Model $entity, string $relation, array $result): static
    {
        return $this;
    }

    public function beforeUpdatePivot(Model $entity, string $relation, int|string $relatedKey, array &$pivot): static
    {
        return $this;
    }

    public function afterUpdatePivot(Model $entity, string $relation, int|string $relatedKey, array $pivot): static
    {
        return $this;
    }

    public function getModel(): string
    {
        return $this->model();
    }
}
