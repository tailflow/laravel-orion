<?php

declare(strict_types=1);

namespace Orion\Specs\Builders\Components\Model;

use Illuminate\Database\Eloquent\Model;
use Orion\Specs\Builders\Components\ModelComponentBuilder;
use Orion\ValueObjects\Specs\ModelResourceComponent;

class ModelResourceComponentBuilder extends ModelComponentBuilder
{
    /**
     * @param Model $resourceModel
     * @return ModelResourceComponent
     */
    public function build(Model $resourceModel): ModelResourceComponent
    {
        $resourceComponentBaseName = class_basename($resourceModel);

        $component = new ModelResourceComponent();
        $component->title = "{$resourceComponentBaseName}Resource";
        $component->type = 'object';
        $component->properties = [
            'allOf' => [
                ['$ref' => "#/components/schemas/{$resourceComponentBaseName}"],
                [
                    'type' => 'object',
                    'properties' => $this->getPropertiesFromSchema($resourceModel),
                ],
            ],
        ];

        return $component;
    }

    /**
     * @param Model $resourceModel
     * @return array
     */
    protected function getPropertiesFromSchema(Model $resourceModel): array
    {
        $columns = $this->schemaManager->getSchemaColumns($resourceModel);

        return collect($columns)
            ->filter(
                function (array $column) use ($resourceModel) {
                    return !$resourceModel->isFillable($column['name']);
                }
            )->map(
                function (array $column) use ($resourceModel) {
                    $propertyClass = $this->schemaManager->resolveSchemaPropertyClass($column, $resourceModel);

                    return $this->propertyBuilder->build($column, $propertyClass);
                }
            )->values()
            ->keyBy('name')
            ->toArray();
    }
}
