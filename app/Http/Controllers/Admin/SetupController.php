<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Services\SettingsService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SetupController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly SettingsService $settings,
    ) {}

    public function index(Request $request): Response
    {
        $tenant = $this->tenantContext->getTenant();
        $productsCount = Product::query()->count();
        $paymentMethodsCount = PaymentMethod::query()->where('is_active', true)->count();

        $scheme = $request->getScheme();
        $host = $request->getHttpHost();

        return Inertia::render('Admin/Setup/Index', [
            'tenant' => $tenant,
            'storeUrl' => "{$scheme}://{$host}",
            'checklist' => [
                'has_products' => $productsCount > 0,
                'products_count' => $productsCount,
                'has_payment_methods' => $paymentMethodsCount > 0,
            ],
            'currentSettings' => [
                'site_name' => $this->settings->get('site_name', $tenant?->name ?? 'My Store'),
                'site_name_ar' => $this->settings->get('site_name_ar', $tenant?->name ?? 'متجري'),
                'primary_color' => $this->settings->get('primary_color', '#0f766e'),
                'currency' => $this->settings->get('currency', $tenant?->currency ?? 'EGP'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'site_name_ar' => ['nullable', 'string', 'max:120'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'currency' => ['required', 'string', 'max:10'],
        ]);

        $this->settings->set('site_name', $data['site_name'], 'general', 'string', true);
        $this->settings->set('site_name_ar', $data['site_name_ar'] ?: $data['site_name'], 'general', 'string', true);
        $this->settings->set('primary_color', $data['primary_color'], 'appearance', 'string', true);
        $this->settings->set('currency', $data['currency'], 'general', 'string', true);

        if ($tenant = $this->tenantContext->getTenant()) {
            $tenant->update(['name' => $data['site_name'], 'currency' => $data['currency']]);
        }

        return back()->with('success', __('Store setup saved!'));
    }
}
