<?php

namespace Orion\Http\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Database\Eloquent\RelationNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Orion\Contracts\RelationsResolver;

class SortableField implements Rule
{
    /**
     * @var string|null $resourceModelClass
     */
    protected $resourceModelClass;

    /**
     * @var RelationsResolver|null $relationsResolver
     */
    protected $relationsResolver;

    /**
     * SortableField constructor.
     *
     * @param string|null $resourceModelClass
     * @param RelationsResolver|null $relationsResolver
     */
    public function __construct(?string $resourceModelClass = null, ?RelationsResolver $relationsResolver = null)
    {
        $this->resourceModelClass = $resourceModelClass;
        $this->relationsResolver = $relationsResolver;
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param string $_
     * @param string $field
     * @return bool
     */
    public function passes($_, $field): bool
    {
        if (!$this->resourceModelClass || !$this->relationsResolver) {
            return true;
        }

        $relationPath = [];

        foreach (array_slice(explode('.', $field), 0, -1) as $relationName) {
            $relationPath[] = $relationName;

            try {
                $relationInstance = $this->relationsResolver->relationInstanceFromParamConstraint(
                    $this->resourceModelClass,
                    implode('.', $relationPath).'.*'
                );
            } catch (RelationNotFoundException $exception) {
                return true;
            }

            if ($relationInstance instanceof HasMany
                || $relationInstance instanceof MorphMany
                || $relationInstance instanceof BelongsToMany
                || ($relationInstance instanceof HasManyThrough && !$relationInstance instanceof HasOneThrough)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'The :input field belongs to a to-many relation and cannot be used for sorting.';
    }
}
