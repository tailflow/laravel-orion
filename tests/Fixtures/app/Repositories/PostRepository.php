<?php

declare(strict_types=1);

namespace Orion\Tests\Fixtures\App\Repositories;

use Illuminate\Database\Eloquent\Model;
use Orion\Repositories\BaseRepository;
use Orion\Tests\Fixtures\App\Models\Post;

class PostRepository extends BaseRepository
{
    public array $calledMethods = [];

    public function model(): string
    {
        return Post::class;
    }

    public function store(array $attributes, ?Model $entity = null): Model
    {
        $this->calledMethods[] = 'store';

        return parent::store($attributes, $entity);
    }

    public function update(Model $entity, array $attributes): Model
    {
        $this->calledMethods[] = 'update';

        return parent::update($entity, $attributes);
    }

    public function destroy(Model $entity, bool $force = false): Model
    {
        $this->calledMethods[] = 'destroy';

        return parent::destroy($entity, $force);
    }

    public function restore(Model $entity): Model
    {
        $this->calledMethods[] = 'restore';

        return parent::restore($entity);
    }

    protected function performStore(Model $entity): static
    {
        $this->calledMethods[] = 'performStore';

        return parent::performStore($entity);
    }

    protected function performUpdate(Model $entity): static
    {
        $this->calledMethods[] = 'performUpdate';

        return parent::performUpdate($entity);
    }

    protected function performDestroy(Model $entity, bool $force): static
    {
        $this->calledMethods[] = 'performDestroy';

        return parent::performDestroy($entity, $force);
    }

    protected function performRestore(Model $entity): static
    {
        $this->calledMethods[] = 'performRestore';

        return parent::performRestore($entity);
    }

    public function beforeStore(Model $entity, array &$attributes): static
    {
        $this->calledMethods[] = 'beforeStore';

        return parent::beforeStore($entity, $attributes);
    }

    public function beforeUpdate(Model $entity, array &$attributes): static
    {
        $this->calledMethods[] = 'beforeUpdate';

        return parent::beforeUpdate($entity, $attributes);
    }

    public function beforeSave(Model $entity, array &$attributes): static
    {
        $this->calledMethods[] = 'beforeSave';

        return parent::beforeSave($entity, $attributes);
    }

    public function beforeDestroy(Model $entity, bool $force): static
    {
        $this->calledMethods[] = 'beforeDestroy';

        return parent::beforeDestroy($entity, $force);
    }

    public function beforeRestore(Model $entity): static
    {
        $this->calledMethods[] = 'beforeRestore';

        return parent::beforeRestore($entity);
    }

    public function afterStore(Model $entity): static
    {
        $this->calledMethods[] = 'afterStore';

        return parent::afterStore($entity);
    }

    public function afterUpdate(Model $entity): static
    {
        $this->calledMethods[] = 'afterUpdate';

        return parent::afterUpdate($entity);
    }

    public function afterSave(Model $entity): static
    {
        $this->calledMethods[] = 'afterSave';

        return parent::afterSave($entity);
    }

    public function afterDestroy(Model $entity): static
    {
        $this->calledMethods[] = 'afterDestroy';

        return parent::afterDestroy($entity);
    }

    public function afterRestore(Model $entity): static
    {
        $this->calledMethods[] = 'afterRestore';

        return parent::afterRestore($entity);
    }
}
