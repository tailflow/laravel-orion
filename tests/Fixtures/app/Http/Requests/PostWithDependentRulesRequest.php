<?php

declare(strict_types=1);

namespace Orion\Tests\Fixtures\App\Http\Requests;

use Orion\Http\Requests\Request;

class PostWithDependentRulesRequest extends Request
{
    /**
     * Rules for the "store" (POST) endpoint.
     *
     * @return array
     */
    public function storeRules(): array
    {
        return [
            'title' => ['string', 'required'],
            'body' => ['string', 'required', 'different:title'],
        ];
    }
}
