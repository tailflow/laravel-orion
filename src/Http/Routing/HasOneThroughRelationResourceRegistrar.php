<?php

declare(strict_types=1);

namespace Orion\Http\Routing;

class HasOneThroughRelationResourceRegistrar extends HasOneRelationResourceRegistrar
{
    /**
     * The default actions for a resourceful controller.
     *
     * @var array
     */
    protected $resourceDefaults = [
        'show',
        'update',
        'destroy',
        'restore',
    ];
}
