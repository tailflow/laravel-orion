<?php

declare(strict_types=1);

namespace Orion\Concerns;

use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

trait HandlesTransactions
{
    /**
     * Runs the given callback in a database transaction, if transactions are enabled.
     *
     * @param Closure $callback
     * @return mixed
     * @throws Throwable
     */
    protected function transaction(Closure $callback): mixed
    {
        if ($this->transactionsAreEnabled() !== true) {
            return $callback();
        }

        return DB::transaction($callback);
    }

    /**
     * Return configuration value
     *
     * @return boolean
     */
    protected function transactionsAreEnabled(): bool
    {
        return (bool) config('orion.transactions.enabled', false);
    }
}
