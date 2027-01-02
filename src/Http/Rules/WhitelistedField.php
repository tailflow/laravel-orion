<?php

declare(strict_types=1);

namespace Orion\Http\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Database\Eloquent\RelationNotFoundException;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Arr;
use Orion\Contracts\RelationsResolver;

class WhitelistedField implements Rule
{
    /**
     * @var string[] $constraints
     */
    protected array $constraints;

    /**
     * @var string|null $resourceModelClass
     */
    protected ?string $resourceModelClass;

    /**
     * @var RelationsResolver|null $relationsResolver
     */
    protected ?RelationsResolver $relationsResolver;

    /**
     * ValidField constructor.
     *
     * @param string[] $constraints
     * @param string|null $resourceModelClass
     * @param RelationsResolver|null $relationsResolver
     */
    public function __construct(
        array $constraints,
        ?string $resourceModelClass = null,
        ?RelationsResolver $relationsResolver = null
    ) {
        $this->constraints = $constraints;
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
        if (in_array($field, $this->constraints, true)) {
            return true;
        }

        if (strpos($field, '.') === false) {
            return in_array('*', $this->constraints, true) && !$this->isHidden($field);
        }

        $nestedParamConstraints = array_filter(
            $this->constraints,
            function ($paramConstraint) {
                return strpos($paramConstraint, '.*') !== false;
            }
        );

        foreach ($nestedParamConstraints as $nestedParamConstraint) {
            if (preg_match($this->convertConstraintToRegex($nestedParamConstraint), $field)) {
                return !$this->isHidden($field);
            }
        }

        return false;
    }

    /**
     * Determine whether the model that the field belongs to hides it.
     *
     * @param string $field
     * @return bool
     */
    protected function isHidden(string $field): bool
    {
        if (!$this->resourceModelClass || !$this->relationsResolver) {
            return false;
        }

        $resourceModel = new $this->resourceModelClass();
        $relations = explode('.', $field);
        $attribute = Arr::first(explode('->', array_pop($relations)));

        foreach ($relations as $relation) {
            try {
                $relationInstance = $this->relationsResolver->relationInstanceFromParamConstraint(
                    get_class($resourceModel),
                    "{$relation}.{$attribute}"
                );
            } catch (RelationNotFoundException $exception) {
                return false;
            }

            if ($relationInstance instanceof MorphTo) {
                return false;
            }

            $resourceModel = $relationInstance->getRelated();
        }

        return in_array($attribute, $resourceModel->getHidden(), true);
    }

    /**
     * @param string $constraint
     * @return string
     */
    protected function convertConstraintToRegex(string $constraint): string
    {
        return '/^'.str_replace('\.\*', '\.[\w.\->]+', preg_quote($constraint, '/')).'$/D';
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'The :input field is not whitelisted.';
    }
}
