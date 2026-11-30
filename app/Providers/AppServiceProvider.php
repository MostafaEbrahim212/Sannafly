<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AI\AiApprovalService;
use App\Services\AI\AiAuditService;
use App\Services\AI\Tools\AiToolRegistry;
use App\Services\AI\Tools\Customer\CompareProductsTool;
use App\Services\AI\Tools\Customer\GetProductAvailabilityTool;
use App\Services\AI\Tools\Customer\GetProductRecommendationsTool;
use App\Services\AI\Tools\Customer\GetStorePoliciesTool;
use App\Services\AI\Tools\Customer\SearchStoreProductsTool;
use App\Services\AI\Tools\Merchant\AnalyzeOrdersTool;
use App\Services\AI\Tools\Merchant\AnalyzeSalesTool;
use App\Services\AI\Tools\Merchant\CreateProductTool;
use App\Services\AI\Tools\Merchant\GenerateBusinessReportTool;
use App\Services\AI\Tools\Merchant\GetLowStockProductsTool;
use App\Services\AI\Tools\Merchant\GetProductDetailsTool;
use App\Services\AI\Tools\Merchant\SearchOrdersTool;
use App\Services\AI\Tools\Merchant\SearchProductsTool;
use App\Services\AI\Tools\Merchant\SuggestDiscountTool;
use App\Services\AI\Tools\Merchant\UpdateProductTool;
use App\Services\AI\Tools\SuperAdmin\AnalyzePlatformErrorsTool;
use App\Services\AI\Tools\SuperAdmin\GetExpiringSubscriptionsTool;
use App\Services\AI\Tools\SuperAdmin\GetFailedPaymentsTool;
use App\Services\AI\Tools\SuperAdmin\GetMerchantDetailsTool;
use App\Services\AI\Tools\SuperAdmin\GetPlatformHealthTool;
use App\Services\AI\Tools\SuperAdmin\GetPlatformRevenueTool;
use App\Services\AI\Tools\SuperAdmin\GetPlatformStatisticsTool;
use App\Services\AI\Tools\SuperAdmin\GetSubscriptionStatisticsTool;
use App\Services\AI\Tools\SuperAdmin\PrepareMerchantStatusChangeTool;
use App\Services\AI\Tools\SuperAdmin\SearchMerchantsTool;
use App\Services\AI\Tools\Support\ClassifySupportIssueTool;
use App\Services\AI\Tools\Support\CreateSupportTicketTool;
use App\Services\AI\Tools\Support\SearchKnowledgeBaseTool;
use App\Services\SettingsService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
        $this->app->singleton(SettingsService::class);

        $this->app->singleton(AiToolRegistry::class, function ($app): AiToolRegistry {
            $registry = new AiToolRegistry(
                $app->make(AiApprovalService::class),
                $app->make(AiAuditService::class),
            );

            $tools = [
                // Merchant
                new SearchProductsTool,
                new CreateProductTool,
                new UpdateProductTool,
                new GetProductDetailsTool,
                new GetLowStockProductsTool,
                new AnalyzeSalesTool,
                new SearchOrdersTool,
                new AnalyzeOrdersTool,
                new GenerateBusinessReportTool,
                new SuggestDiscountTool,
                // Super Admin & Platform
                new GetPlatformStatisticsTool,
                new GetPlatformRevenueTool,
                new SearchMerchantsTool,
                new GetMerchantDetailsTool,
                new GetSubscriptionStatisticsTool,
                new GetExpiringSubscriptionsTool,
                new GetFailedPaymentsTool,
                new GetPlatformHealthTool,
                new AnalyzePlatformErrorsTool,
                new PrepareMerchantStatusChangeTool,
                // Customer Storefront
                new SearchStoreProductsTool,
                new CompareProductsTool,
                new GetProductAvailabilityTool,
                new GetStorePoliciesTool,
                new GetProductRecommendationsTool,
                // Support
                new SearchKnowledgeBaseTool,
                new ClassifySupportIssueTool,
                new CreateSupportTicketTool,
            ];

            foreach ($tools as $tool) {
                $registry->register($tool);
            }

            return $registry;
        });
    }

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->isActive()) {
                return false;
            }

            if ($user->isSuperAdmin()) {
                return true;
            }

            return $user->hasPermission($ability) ? true : null;
        });

        if (! $this->app->runningUnitTests()) {
            DB::listen(function (QueryExecuted $query): void {
                if ($query->time >= 500) {
                    Log::channel('slow_queries')->warning('Slow database query', [
                        'time_ms' => round($query->time, 2),
                        'connection' => $query->connectionName,
                        'sql' => $query->sql,
                    ]);
                }
            });
        }
    }
}
