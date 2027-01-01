<?php

namespace Orion\Tests\Fixtures\App\Http\Controllers;

use Orion\Http\Controllers\RelationController;
use Orion\Tests\Fixtures\App\Models\Company;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;

class CompanyTeamsWithPolicyController extends RelationController
{
    /**
     * @var string|null $model
     */
    protected $model = Company::class;

    /**
     * @var string $relation
     */
    protected $relation = 'teams';

    /**
     * @var string|null $policy
     */
    protected $policy = GreenPolicy::class;

    /**
     * @var string|null $policy
     */
    protected $parentPolicy = GreenPolicy::class;
}
