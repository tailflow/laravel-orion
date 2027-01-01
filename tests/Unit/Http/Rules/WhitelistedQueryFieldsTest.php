<?php

declare(strict_types=1);

namespace Orion\Tests\Unit\Http\Rules;

use Orion\Http\Rules\WhitelistedQueryFields;
use Orion\Tests\Unit\TestCase;

class WhitelistedQueryFieldsTest extends TestCase
{
    /** @test */
    public function empty_value(): void
    {
        $rule = new WhitelistedQueryFields(['some-field']);
        $this->assertFalse($rule->passes('', null));
    }
}
