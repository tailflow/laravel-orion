<?php

declare(strict_types=1);

namespace Orion\Http\Routing;

class HasManyThroughRelationResourceRegistrar extends HasManyRelationResourceRegistrar
{
    /**
     * The default actions for a resourceful controller.
     *
     * @var array
     */
    protected $resourceDefaults = [
        'search',
        'batchUpdate',
        'batchDestroy',
        'batchRestore',
        'dissociate',
        'index',
        'show',
        'update',
        'destroy',
        'restore',
    ];
}
