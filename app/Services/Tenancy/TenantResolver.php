<?php

namespace App\Services\Tenancy;

use App\Models\Tenant;
use App\Models\TenantDomain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class TenantResolver
{
    public function resolve(Request $request): ?Tenant
    {
        if (! Schema::hasTable('tenants')) {
            return null;
        }

        $host = strtolower(trim($request->getHost()));
        $platformDomain = strtolower(trim((string) config('saas.platform_domain', 'localhost')));
        $defaultDomain = strtolower(trim((string) config('saas.default_domain', '')));

        // 1. Exact platform root host (e.g., localhost, sannafly.com, www.sannafly.com) -> platform context unless default_domain overrides in single/local mode
        if ($host === $platformDomain || $host === "www.{$platformDomain}") {
            if ($defaultDomain !== '' && $defaultDomain !== $host) {
                return $this->findByHost($defaultDomain, $platformDomain);
            }

            return null;
        }

        // 2. Subdomain of platform domain (e.g., store1.sannafly.com or store1.localhost)
        if ($platformDomain !== '' && str_ends_with($host, ".{$platformDomain}")) {
            $sub = substr($host, 0, -strlen(".{$platformDomain}"));
            if ($sub !== '' && ! str_contains($sub, '.') && ! in_array($sub, config('saas.reserved_subdomains', []), true)) {
                return Tenant::query()->where('subdomain', $sub)->first();
            }

            return null;
        }

        // 3. Verified custom domain
        if (config('saas.allow_custom_domains', true)) {
            return $this->findByCustomDomain($host);
        }

        return null;
    }

    private function findByHost(string $host, string $platformDomain): ?Tenant
    {
        if ($platformDomain !== '' && str_ends_with($host, ".{$platformDomain}")) {
            $sub = substr($host, 0, -strlen(".{$platformDomain}"));

            return Tenant::query()->where('subdomain', $sub)->first();
        }

        return $this->findByCustomDomain($host);
    }

    private function findByCustomDomain(string $host): ?Tenant
    {
        if (Schema::hasTable('tenant_domains')) {
            $domainRecord = TenantDomain::query()
                ->where('domain', $host)
                ->where('is_verified', true)
                ->with('tenant')
                ->first();

            if ($domainRecord?->tenant) {
                return $domainRecord->tenant;
            }
        }

        return Tenant::query()->where('custom_domain', $host)->first();
    }
}
