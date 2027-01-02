<?php

declare(strict_types=1);

namespace Orion\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Collection;
use Orion\Http\Requests\Request;
use Orion\Http\Resources\Resource;

trait BuildsResponses
{
    protected $meta = [];

    /**
     * Appends attributes to the given entity, hides its relations that were not requested and builds the response.
     *
     * @param Request $request
     * @param Model $entity
     * @return JsonResource
     */
    public function entityResponse(Request $request, Model $entity): JsonResource
    {
        $entity = $this->getAppendsResolver()->appendToEntity($entity, $request);
        $entity = $this->getRelationsResolver()->guardRelations(
            $entity,
            $this->getRelationsResolver()->requestedRelations($request)
        );

        $resourceClass = $this->getResource();

        /** @var Resource $resource */
        $resource = new $resourceClass($entity);

        return $this->addMetaToResource($resource);
    }

    /**
     * Appends attributes to the given entities, hides their relations that were not requested and builds the response.
     *
     * @param Request $request
     * @param LengthAwarePaginator|Collection $entities
     * @return ResourceCollection
     */
    public function collectionResponse(Request $request, $entities): ResourceCollection
    {
        $entities = $this->getAppendsResolver()->appendToCollection($entities, $request);

        $this->getRelationsResolver()->guardRelationsForCollection(
            $entities instanceof Paginator ? $entities->getCollection() : $entities,
            $this->getRelationsResolver()->requestedRelations($request)
        );

        if ($collectionResourceClass = $this->getCollectionResource()) {
            $collectionResource = new $collectionResourceClass($entities);
        } else {
            $resource = $this->getResource();

            $collectionResource = $resource::collection($entities);
        }

        return $this->addMetaToResource($collectionResource);
    }

    public function withMeta(string $key, $value): self
    {
        $this->meta[$key] = $value;

        return $this;
    }

    /**
     * @param JsonResource|ResourceCollection $resource
     * @return JsonResource|ResourceCollection
     */
    protected function addMetaToResource($resource)
    {
        if (count($this->meta)) {
            $resource->additional(
                [
                    'meta' => $this->meta,
                ]
            );
        }

        return $resource;
    }
}
