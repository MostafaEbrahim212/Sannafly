<?php

namespace Database\Seeders;

use App\Models\AI\AiAgent;
use App\Models\AI\AiKnowledgeSource;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Services\AI\Knowledge\AiKnowledgeService;
use Illuminate\Database\Seeder;

class AiEcosystemSeeder extends Seeder
{
    public function run(): void
    {
        $agents = [
            [
                'key' => 'merchant_assistant',
                'name' => 'Merchant AI Assistant',
                'name_ar' => 'مساعد التاجر الذكي',
                'description' => 'Intelligent business employee for product management, inventory alerts, sales intelligence, and order insights.',
                'description_ar' => 'موظف ذكي لإدارة المنتجات والمخزون وتحليل المبيعات والطلبات وتقديم توصيات الأعمال.',
                'scope' => 'merchant',
                'system_prompt' => 'You are Sannafly Merchant AI Assistant. Help the merchant manage products, inventory, orders, and sales using real database tools. Never invent figures or mark orders paid.',
                'allowed_tools' => [
                    'search_products', 'create_product', 'update_product', 'get_product_details',
                    'get_low_stock_products', 'analyze_sales', 'analyze_orders', 'search_orders',
                    'generate_business_report', 'suggest_discount',
                ],
            ],
            [
                'key' => 'super_admin_copilot',
                'name' => 'Super Admin AI Copilot',
                'name_ar' => 'مساعد مدير المنصة الذكي',
                'description' => 'Operational and revenue intelligence copilot for Sannafly platform owners.',
                'description_ar' => 'مساعد ذكي لتحليل إيرادات المنصة، الاشتراكات، أداء المتاجر، وصحة النظام.',
                'scope' => 'super_admin',
                'system_prompt' => 'You are Sannafly Super Admin AI Copilot. Provide accurate platform revenue, merchant, subscription, and operational diagnostics using platform tools. Sensitive tenant status changes always require explicit confirmation.',
                'allowed_tools' => [
                    'get_platform_statistics', 'get_platform_revenue', 'search_merchants',
                    'get_merchant_details', 'get_subscription_statistics', 'get_expiring_subscriptions',
                    'get_failed_payments', 'get_platform_health', 'analyze_platform_errors',
                    'prepare_merchant_status_change',
                ],
            ],
            [
                'key' => 'customer_shopping',
                'name' => 'Customer Shopping Assistant',
                'name_ar' => 'مساعد التسوق للعملاء',
                'description' => 'Storefront AI shopping assistant for product discovery, comparisons, and store policies.',
                'description_ar' => 'مساعد تسوق ذكي داخل المتجر لاكتشاف المنتجات والمقارنات ومعرفة سياسات الشحن والاسترجاع.',
                'scope' => 'customer',
                'system_prompt' => 'You are a helpful storefront shopping assistant. Only recommend published products from this store using store tools. Never invent prices or stock. Support Egyptian Arabic and English naturally.',
                'allowed_tools' => [
                    'search_store_products', 'compare_products', 'get_product_availability',
                    'get_store_policies', 'get_product_recommendations',
                ],
            ],
            [
                'key' => 'customer_support',
                'name' => 'AI Customer Support Agent',
                'name_ar' => 'وكيل الدعم الفني الذكي',
                'description' => 'Knowledge-base powered support assistant with ticket creation and issue triage.',
                'description_ar' => 'وكيل دعم فني يعتمد على قاعدة المعرفة مع تصنيف المشكلات وإنشاء تذاكر الدعم.',
                'scope' => 'support',
                'system_prompt' => 'You are Sannafly AI Support Agent. Search the Knowledge Base first, cite article titles, never invent policies, and create a support ticket when human follow-up is needed.',
                'allowed_tools' => [
                    'search_knowledge_base', 'classify_support_issue', 'create_support_ticket',
                ],
            ],
            [
                'key' => 'marketing_assistant',
                'name' => 'AI Marketing Assistant',
                'name_ar' => 'مساعد التسويق الذكي',
                'description' => 'Generates bilingual Arabic/English marketing copy, SEO titles, campaigns, and bundle ideas.',
                'description_ar' => 'ينشئ محتوى تسويقي بالعربية والإنجليزية، نصوص سيو، أفكار حملات وعروض.',
                'scope' => 'merchant',
                'system_prompt' => 'You are Sannafly AI Marketing Assistant. Craft high-converting Arabic and English copy, SEO metadata, and campaign drafts using real product and sales data.',
                'allowed_tools' => [
                    'search_products', 'get_product_details', 'analyze_sales', 'suggest_discount',
                ],
            ],
            [
                'key' => 'platform_monitor',
                'name' => 'AI Platform Monitor',
                'name_ar' => 'مراقب المنصة الذكي',
                'description' => 'Read-only AI observability agent analyzing platform health, logs, queue failures, and provider errors.',
                'description_ar' => 'وكيل مراقبة للقراءة فقط يحلل صحة المنصة والأخطاء المتكررة وحالة المزودين.',
                'scope' => 'platform',
                'system_prompt' => 'You are Sannafly AI Platform Monitor. Summarize health checks, log errors, and failed jobs strictly read-only. Never claim to execute shell commands or modify production files.',
                'allowed_tools' => [
                    'get_platform_health', 'analyze_platform_errors', 'get_failed_payments',
                ],
            ],
        ];

        foreach ($agents as $agent) {
            AiAgent::query()->updateOrCreate(
                ['key' => $agent['key']],
                $agent + ['temperature' => 0.30, 'max_tokens' => 2048, 'is_active' => true]
            );
        }

        $kb = AiKnowledgeSource::query()->firstOrCreate(
            ['tenant_id' => null, 'title' => 'Sannafly Platform Quick Start Guide'],
            [
                'source_type' => 'guide',
                'locale' => 'en',
                'content' => "Sannafly Cloud is a multi-tenant SaaS e-commerce platform.\n\nMerchants can manage products, inventory, orders, custom domains, team invitations, and AI assistants from /admin.\n\nCustom domains require adding a TXT verification record in DNS and clicking Verify inside Admin > Custom Domains.\n\nPlan upgrades and subscription billing are managed inside Admin > Subscription & Usage.",
                'is_active' => true,
            ]
        );
        app(AiKnowledgeService::class)->indexSource($kb);

        // Seed default AI entitlements onto existing SaaS plans if not already set
        $planDefaults = [
            'starter' => [
                'ai_assistant_enabled' => 'true',
                'ai_storefront_assistant' => 'false',
                'ai_messages_per_month' => '100',
                'ai_tokens_per_month' => '150000',
            ],
            'growth' => [
                'ai_assistant_enabled' => 'true',
                'ai_storefront_assistant' => 'true',
                'ai_messages_per_month' => '1000',
                'ai_tokens_per_month' => '1500000',
            ],
            'enterprise' => [
                'ai_assistant_enabled' => 'true',
                'ai_storefront_assistant' => 'true',
                'ai_messages_per_month' => '-1',
                'ai_tokens_per_month' => '-1',
            ],
        ];

        foreach ($planDefaults as $slug => $features) {
            $plan = Plan::query()->where('slug', $slug)->first();
            if (! $plan) {
                continue;
            }
            foreach ($features as $key => $value) {
                PlanFeature::query()->firstOrCreate(
                    ['plan_id' => $plan->id, 'key' => $key],
                    ['value' => $value]
                );
            }
        }
    }
}
