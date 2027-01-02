<?php

declare(strict_types=1);

namespace Orion\Tests\Fixtures\App\Repositories;

use Illuminate\Database\Eloquent\Model;
use Orion\Repositories\BaseRepository;
use Orion\Tests\Fixtures\App\Models\User;

class UserRepository extends BaseRepository
{
    public array $calledMethods = [];

    public function model(): string
    {
        return User::class;
    }

    public function attach(Model $entity, string $relation, array $resources, bool $duplicates = false): array
    {
        $this->calledMethods[] = 'attach';

        return parent::attach($entity, $relation, $resources, $duplicates);
    }

    public function detach(Model $entity, string $relation, array $keys): array
    {
        $this->calledMethods[] = 'detach';

        return parent::detach($entity, $relation, $keys);
    }

    public function sync(Model $entity, string $relation, array $resources, bool $detaching = true): array
    {
        $this->calledMethods[] = 'sync';

        return parent::sync($entity, $relation, $resources, $detaching);
    }

    public function toggle(Model $entity, string $relation, array $resources): array
    {
        $this->calledMethods[] = 'toggle';

        return parent::toggle($entity, $relation, $resources);
    }

    public function updatePivot(Model $entity, string $relation, int|string $relatedKey, array $pivot): int
    {
        $this->calledMethods[] = 'updatePivot';

        return parent::updatePivot($entity, $relation, $relatedKey, $pivot);
    }

    public function beforeAttach(Model $entity, string $relation, array &$resources): static
    {
        $this->calledMethods[] = 'beforeAttach';

        return parent::beforeAttach($entity, $relation, $resources);
    }

    public function afterAttach(Model $entity, string $relation, array $result): static
    {
        $this->calledMethods[] = 'afterAttach';

        return parent::afterAttach($entity, $relation, $result);
    }

    public function beforeDetach(Model $entity, string $relation, array &$keys): static
    {
        $this->calledMethods[] = 'beforeDetach';

        return parent::beforeDetach($entity, $relation, $keys);
    }

    public function afterDetach(Model $entity, string $relation, array $keys): static
    {
        $this->calledMethods[] = 'afterDetach';

        return parent::afterDetach($entity, $relation, $keys);
    }

    public function beforeSync(Model $entity, string $relation, array &$resources): static
    {
        $this->calledMethods[] = 'beforeSync';

        return parent::beforeSync($entity, $relation, $resources);
    }

    public function afterSync(Model $entity, string $relation, array $result): static
    {
        $this->calledMethods[] = 'afterSync';

        return parent::afterSync($entity, $relation, $result);
    }

    public function beforeToggle(Model $entity, string $relation, array &$resources): static
    {
        $this->calledMethods[] = 'beforeToggle';

        return parent::beforeToggle($entity, $relation, $resources);
    }

    public function afterToggle(Model $entity, string $relation, array $result): static
    {
        $this->calledMethods[] = 'afterToggle';

        return parent::afterToggle($entity, $relation, $result);
    }

    public function beforeUpdatePivot(Model $entity, string $relation, int|string $relatedKey, array &$pivot): static
    {
        $this->calledMethods[] = 'beforeUpdatePivot';

        return parent::beforeUpdatePivot($entity, $relation, $relatedKey, $pivot);
    }

    public function afterUpdatePivot(Model $entity, string $relation, int|string $relatedKey, array $pivot): static
    {
        $this->calledMethods[] = 'afterUpdatePivot';

        return parent::afterUpdatePivot($entity, $relation, $relatedKey, $pivot);
    }
}
