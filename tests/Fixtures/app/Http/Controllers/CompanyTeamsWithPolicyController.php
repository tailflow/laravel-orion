<?php

declare(strict_types=1);

namespace Orion\Tests\Fixtures\App\Http\Controllers;

use Orion\Http\Controllers\RelationController;
use Orion\Tests\Fixtures\App\Models\Company;
use Orion\Tests\Fixtures\App\Policies\GreenPolicy;

class CompanyTeamsWithPolicyController extends RelationController
{
    protected ?string $policy = GreenPolicy::class;

    protected ?string $parentPolicy = GreenPolicy::class;

    public function model(): string
    {
        return Company::class;
    }

    public function relation(): string
    {
        return 'teams';
    }
}
