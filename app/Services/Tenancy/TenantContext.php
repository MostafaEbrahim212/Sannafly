<?php

namespace App\Services\Tenancy;

use App\Models\Tenant;

class TenantContext
{
    private ?Tenant $tenant = null;

    private bool $bypassScope = false;

    public function setTenant(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function check(): bool
    {
        return $this->tenant !== null && ! $this->bypassScope;
    }

    public function isBypassed(): bool
    {
        return $this->bypassScope;
    }

    /**
     * Execute a callback without applying the global TenantScope.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runWithoutTenant(callable $callback): mixed
    {
        $prev = $this->bypassScope;
        $this->bypassScope = true;
        try {
            return $callback();
        } finally {
            $this->bypassScope = $prev;
        }
    }

    /**
     * Temporarily switch active tenant context (e.g. inside queued jobs or provisioning).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runForTenant(Tenant $tenant, callable $callback): mixed
    {
        $prevTenant = $this->tenant;
        $prevBypass = $this->bypassScope;
        $this->tenant = $tenant;
        $this->bypassScope = false;
        try {
            return $callback();
        } finally {
            $this->tenant = $prevTenant;
            $this->bypassScope = $prevBypass;
        }
    }
}
