<?php

declare(strict_types=1);

namespace Orion\Contracts;

interface SearchBuilder
{
    public function __construct(array $searchableBy, string $strategy = 'like');

    public function searchableBy(): array;

    public function searchStrategy(): string;
}
