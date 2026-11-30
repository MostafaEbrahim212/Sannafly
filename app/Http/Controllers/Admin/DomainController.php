<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\TenantDomain;
use App\Services\Saas\DnsVerifier;
use App\Services\Saas\QuotaService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DomainController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly QuotaService $quotas,
        private readonly DnsVerifier $dnsVerifier,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if(! $tenant, 404);

        $tenant->load('plan.features');

        return Inertia::render('Admin/Domains/Index', [
            'domains' => TenantDomain::query()->where('tenant_id', $tenant->id)->latest()->get(),
            'allowCustomDomains' => (bool) config('saas.allow_custom_domains', true)
                && ($tenant->plan?->hasFeature('custom_domains') ?? false),
            'quota' => [
                'used' => $this->quotas->currentUsage($tenant, 'max_custom_domains'),
                'limit' => $this->quotas->limitFor($tenant, 'max_custom_domains'),
            ],
            'platformDomain' => config('saas.platform_domain', 'localhost'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if(! $tenant, 404);

        if (! config('saas.allow_custom_domains', true)) {
            return back()->with('error', __('Custom domains are disabled on this platform.'));
        }

        $tenant->loadMissing('plan.features');
        if ($tenant->plan && ! $tenant->plan->hasFeature('custom_domains')) {
            return back()->with('error', __('Custom domains are not included in your current plan. Upgrade your plan to unlock custom domains.'));
        }

        $data = $request->validate([
            'domain' => [
                'required',
                'string',
                'max:253',
                'regex:/^([a-z0-9-]+\.)+[a-z]{2,}$/i',
                Rule::unique('tenant_domains', 'domain'),
            ],
        ]);

        try {
            $this->quotas->consumeAtomically($tenant, 'max_custom_domains', function () use ($tenant, $data): void {
                TenantDomain::query()->create([
                    'tenant_id' => $tenant->id,
                    'domain' => Str::lower(trim($data['domain'])),
                    'is_primary' => false,
                    'is_verified' => false,
                    'verification_token' => 'sannafly-verify='.Str::random(32),
                ]);
            });
        } catch (QuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Custom domain added. Add the DNS TXT record to verify ownership.'));
    }

    public function verify(TenantDomain $domain): RedirectResponse
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if(! $tenant || (int) $domain->tenant_id !== (int) $tenant->id, 403);

        if ($domain->is_verified) {
            return back()->with('info', __('Domain is already verified.'));
        }

        $token = (string) $domain->verification_token;
        if (! $this->dnsVerifier->hasTxtRecord($domain->domain, $token)) {
            return back()->with('error', __('DNS TXT verification record not found yet. Please wait for DNS propagation and try again.'));
        }

        $domain->update([
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        return back()->with('success', __('Domain verified successfully!'));
    }

    public function makePrimary(TenantDomain $domain): RedirectResponse
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if(! $tenant || (int) $domain->tenant_id !== (int) $tenant->id, 403);

        if (! $domain->is_verified) {
            return back()->with('error', __('Verify the domain before setting it as primary.'));
        }

        TenantDomain::query()->where('tenant_id', $tenant->id)->update(['is_primary' => false]);
        $domain->update(['is_primary' => true]);
        $tenant->update(['custom_domain' => $domain->domain]);

        return back()->with('success', __('Primary domain updated.'));
    }

    public function destroy(TenantDomain $domain): RedirectResponse
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if(! $tenant || (int) $domain->tenant_id !== (int) $tenant->id, 403);

        if ($tenant->custom_domain === $domain->domain) {
            $tenant->update(['custom_domain' => null]);
        }

        $domain->delete();
        $this->quotas->forgetUsage($tenant, 'max_custom_domains');

        return back()->with('success', __('Custom domain removed.'));
    }
}
