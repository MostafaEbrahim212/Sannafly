<?php

use App\Models\AI\AiAgent;
use App\Models\AI\AiApprovalRequest;
use App\Models\AI\AiAutomation;
use App\Models\AI\AiKnowledgeSource;
use App\Models\AI\AiProvider;
use App\Models\AI\AiUsageRecord;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\Product;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AI\AiApprovalService;
use App\Services\AI\AiOrchestrator;
use App\Services\AI\Knowledge\AiKnowledgeService;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolRegistry;
use App\Services\SettingsService;
use App\Services\Tenancy\TenantContext;
use Database\Seeders\AiEcosystemSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SaasPlansSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['saas.mode' => true, 'saas.platform_domain' => 'sannafly.test']);
    $this->seed([RbacSeeder::class, SaasPlansSeeder::class, AiEcosystemSeeder::class]);
});

function makeAiTenant(string $sub, ?Plan $plan = null): array
{
    $plan ??= Plan::query()->where('slug', 'growth')->firstOrFail();
    $tenant = Tenant::query()->create([
        'name' => ucfirst($sub).' Store',
        'slug' => $sub,
        'subdomain' => $sub,
        'plan_id' => $plan->id,
        'status' => 'active',
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id, 'status' => 'active']);
    app(TenantContext::class)->runForTenant($tenant, function () use ($user): void {
        $role = Role::query()->create(['name' => 'Owner', 'slug' => 'owner', 'is_system' => true]);
        $permIds = Permission::query()->pluck('id')->all();
        $role->permissions()->sync($permIds);
        $user->roles()->sync([$role->id]);
    });

    return [$tenant, $user];
}

it('encrypts provider api keys, never leaks secrets to frontend, and falls back when primary provider fails', function () {
    $superAdmin = User::factory()->create(['is_super_admin' => true, 'status' => 'active']);

    $fallback = AiProvider::query()->create([
        'name' => 'Fallback Gemini',
        'slug' => 'fallback-gemini',
        'driver' => AiProvider::DRIVER_GEMINI,
        'api_key' => 'gem-secret-fallback',
        'default_model' => 'gemini-2.0-flash',
        'is_active' => true,
    ]);

    $primary = AiProvider::query()->create([
        'name' => 'Primary OpenAI',
        'slug' => 'primary-openai',
        'driver' => AiProvider::DRIVER_OPENAI,
        'api_key' => 'sk-super-secret-xyz',
        'default_model' => 'gpt-4o-mini',
        'fallback_provider_id' => $fallback->id,
        'is_active' => true,
    ]);

    expect($primary->getRawOriginal('api_key'))->not->toBe('sk-super-secret-xyz');

    $res = $this->actingAs($superAdmin)->get('/super-admin/ai');
    $res->assertOk();
    $res->assertDontSee('sk-super-secret-xyz');
    $res->assertDontSee('gem-secret-fallback');

    [$tenant, $merchant] = makeAiTenant('ai-fallback-shop');
    $agent = AiAgent::query()->where('key', 'merchant_assistant')->firstOrFail();
    $agent->update(['ai_provider_id' => $primary->id]);

    Http::fake([
        'api.openai.com/*' => Http::response(['error' => ['message' => 'Rate limited']], 429),
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => 'Fallback Gemini response OK']]],
                'finishReason' => 'STOP',
            ]],
            'usageMetadata' => ['promptTokenCount' => 12, 'candidatesTokenCount' => 8],
        ], 200),
    ]);

    $out = app(TenantContext::class)->runForTenant($tenant, fn () => app(AiOrchestrator::class)->sendMessage(
        agent: $agent,
        userInput: 'Hello assistant',
        tenant: $tenant,
        user: $merchant,
    ));

    expect($out['assistant_message']->content)->toBe('Fallback Gemini response OK');
    expect($out['assistant_message']->ai_provider_id)->toBe($fallback->id);
});

it('executes merchant AI tool calls to create real products and enforces tenant isolation & approval workflows', function () {
    $provider = AiProvider::query()->create([
        'name' => 'OpenAI Test',
        'slug' => 'openai-test',
        'driver' => AiProvider::DRIVER_OPENAI,
        'api_key' => 'sk-test-123',
        'default_model' => 'gpt-4o-mini',
        'is_active' => true,
    ]);

    $agent = AiAgent::query()->where('key', 'merchant_assistant')->firstOrFail();
    $agent->update(['ai_provider_id' => $provider->id]);

    [$tenantA, $merchantA] = makeAiTenant('ai-alpha');
    [$tenantB, $merchantB] = makeAiTenant('ai-beta');

    Product::factory()->create(['tenant_id' => $tenantB->id, 'name' => 'Secret Beta Watch', 'sku' => 'BETA-99']);

    // Simulate AI calling create_product then returning final text
    Http::fakeSequence('api.openai.com/*')
        ->push([
            'choices' => [[
                'message' => [
                    'content' => '',
                    'tool_calls' => [[
                        'id' => 'call_1',
                        'function' => [
                            'name' => 'create_product',
                            'arguments' => json_encode([
                                'name' => 'AI Created Watch',
                                'sku' => 'AI-WATCH-1',
                                'status' => 'draft',
                                'tenant_id' => $tenantB->id, // forged tenant_id must be ignored
                            ]),
                        ],
                    ]],
                ],
            ]],
            'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 15],
        ], 200)
        ->push([
            'choices' => [[
                'message' => ['content' => 'Created AI Created Watch in your store.'],
            ]],
            'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 10],
        ], 200);

    $res = $this->actingAs($merchantA)->postJson('http://ai-alpha.sannafly.test/admin/ai/chat', [
        'message' => 'Create a watch product SKU AI-WATCH-1',
    ]);
    $res->assertOk()->assertJsonPath('ok', true);

    expect(Product::withoutTenantScope()->where('tenant_id', $tenantA->id)->where('sku', 'AI-WATCH-1')->count())->toBe(1);
    expect(Product::withoutTenantScope()->where('tenant_id', $tenantB->id)->where('sku', 'AI-WATCH-1')->count())->toBe(0);

    // Merchant B cannot access Merchant A conversation
    $convId = $res->json('conversation.id');
    $this->actingAs($merchantB)->getJson("http://ai-beta.sannafly.test/admin/ai/conversations/{$convId}")->assertForbidden();

    // Merchant cannot access Super Admin AI Control Center
    $this->actingAs($merchantA)->get('http://ai-alpha.sannafly.test/super-admin/ai')->assertForbidden();

    // Sensitive tool requires explicit approval & cannot execute twice
    $registry = app(AiToolRegistry::class);
    $productA = Product::withoutTenantScope()->where('tenant_id', $tenantA->id)->firstOrFail();
    $dispatch = app(TenantContext::class)->runForTenant($tenantA, fn () => $registry->dispatch('update_product', [
        'product_id' => $productA->id,
        'name' => 'Approved Updated Name',
    ], new AiToolContext($agent, $tenantA, $merchantA)));

    expect($dispatch['requires_approval'])->toBeTrue();
    $approval = AiApprovalRequest::query()->findOrFail($dispatch['approval_id']);

    $this->actingAs($merchantA)->postJson("http://ai-alpha.sannafly.test/admin/ai/approvals/{$approval->id}/approve")
        ->assertOk()
        ->assertJsonPath('approval.status', 'executed');

    expect($productA->fresh()->name)->toBe('Approved Updated Name');

    // Replay must be rejected
    $this->actingAs($merchantA)->postJson("http://ai-alpha.sannafly.test/admin/ai/approvals/{$approval->id}/approve")
        ->assertStatus(422);

    // Expired approval cannot execute
    $expired = AiApprovalRequest::query()->create([
        'tenant_id' => $tenantA->id,
        'user_id' => $merchantA->id,
        'agent_key' => 'merchant_assistant',
        'tool_name' => 'update_product',
        'action_title' => 'Expired action',
        'arguments' => ['product_id' => $productA->id, 'name' => 'Should Not Apply'],
        'status' => AiApprovalRequest::STATUS_PENDING,
        'confirmation_token' => 'expired-token-123',
        'expires_at' => now()->subMinute(),
    ]);

    expect(fn () => app(AiApprovalService::class)->approveAndExecute($expired, $merchantA, $tenantA, $registry))
        ->toThrow(RuntimeException::class);
});

it('enforces AI message quotas, storefront isolation, knowledge RAG isolation, and scheduled automations', function () {
    $provider = AiProvider::query()->create([
        'name' => 'OpenAI Quota Test',
        'slug' => 'openai-quota',
        'driver' => AiProvider::DRIVER_OPENAI,
        'api_key' => 'sk-quota-123',
        'default_model' => 'gpt-4o-mini',
        'is_active' => true,
    ]);
    AiAgent::query()->update(['ai_provider_id' => $provider->id]);

    $tightPlan = Plan::query()->create([
        'name' => 'Tight AI Plan',
        'name_ar' => 'باقة محدودة',
        'slug' => 'tight-ai-plan',
        'monthly_price' => 10,
        'yearly_price' => 100,
        'is_active' => true,
        'sort_order' => 99,
    ]);
    PlanFeature::query()->create(['plan_id' => $tightPlan->id, 'key' => 'ai_assistant_enabled', 'value' => 'true']);
    PlanFeature::query()->create(['plan_id' => $tightPlan->id, 'key' => 'ai_storefront_assistant', 'value' => 'false']);
    PlanFeature::query()->create(['plan_id' => $tightPlan->id, 'key' => 'ai_messages_per_month', 'value' => '1']);

    [$tenantTight, $merchantTight] = makeAiTenant('tight-ai', $tightPlan);

    // Storefront AI config reports disabled when plan lacks ai_storefront_assistant
    app(TenantContext::class)->runForTenant($tenantTight, fn () => app(SettingsService::class)->set('ai_storefront_enabled', '1'));
    $this->getJson('http://tight-ai.sannafly.test/ai/storefront/config')
        ->assertOk()
        ->assertJsonPath('enabled', false);

    Http::fake([
        'api.openai.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'First reply OK']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ], 200),
    ]);

    // 1st message succeeds
    $this->actingAs($merchantTight)->postJson('http://tight-ai.sannafly.test/admin/ai/chat', [
        'message' => 'First message',
    ])->assertOk();

    // 2nd message hits 429 quota_exceeded
    $this->actingAs($merchantTight)->postJson('http://tight-ai.sannafly.test/admin/ai/chat', [
        'message' => 'Second message over quota',
    ])->assertStatus(429)->assertJsonPath('code', 'quota_exceeded');

    // Knowledge RAG isolation
    [$tenantOther] = makeAiTenant('kb-other');
    $srcA = AiKnowledgeSource::query()->create([
        'tenant_id' => $tenantTight->id,
        'title' => 'Tight Shipping Policy',
        'source_type' => 'policy',
        'locale' => 'en',
        'content' => 'Express shipping takes 24 hours inside Cairo.',
        'is_active' => true,
    ]);
    app(AiKnowledgeService::class)->indexSource($srcA);

    expect(app(AiKnowledgeService::class)->search('Cairo express shipping', $tenantTight))->toHaveCount(1);
    expect(app(AiKnowledgeService::class)->search('Cairo express shipping', $tenantOther))->toHaveCount(0);

    // Scheduled automation runs cleanly
    $adminAgent = AiAgent::query()->where('key', 'platform_monitor')->firstOrFail();
    $auto = AiAutomation::query()->create([
        'ai_agent_id' => $adminAgent->id,
        'name' => 'Daily Health Check',
        'prompt' => 'Summarize platform health',
        'schedule_cron' => '0 9 * * *',
        'is_active' => true,
    ]);

    $this->artisan('ai:run-automations')->assertSuccessful();
    expect($auto->executions()->count())->toBe(1);
    expect($auto->executions()->first()->status)->toBe('completed');
});

it('calculates model-specific costs, streams SSE responses, and blocks adversarial cross-tenant and privilege-escalation attempts', function () {
    $superAdmin = User::factory()->create(['is_super_admin' => true, 'status' => 'active']);
    $provider = AiProvider::query()->create([
        'name' => 'OpenAI Cost Test',
        'slug' => 'openai-cost',
        'driver' => AiProvider::DRIVER_OPENAI,
        'api_key' => 'sk-cost-123',
        'default_model' => 'gpt-4o-custom',
        'is_active' => true,
    ]);

    // Super Admin configures custom model pricing via controller
    $this->actingAs($superAdmin)->post("/super-admin/ai/providers/{$provider->id}/models", [
        'model_id' => 'gpt-4o-custom',
        'display_name' => 'GPT-4o Custom',
        'input_cost_per_1k' => 0.002000,
        'output_cost_per_1k' => 0.006000,
    ])->assertRedirect();

    $agent = AiAgent::query()->where('key', 'merchant_assistant')->firstOrFail();
    $agent->update(['ai_provider_id' => $provider->id, 'model_id' => 'gpt-4o-custom']);

    [$tenantA, $merchantA] = makeAiTenant('cost-alpha');
    [$tenantB, $merchantB] = makeAiTenant('cost-beta');

    // Unauthorized merchant cannot configure Super Admin model pricing
    $this->actingAs($merchantA)->post("http://cost-alpha.sannafly.test/super-admin/ai/providers/{$provider->id}/models", [
        'model_id' => 'evil',
        'display_name' => 'Evil',
        'input_cost_per_1k' => 0,
        'output_cost_per_1k' => 0,
    ])->assertForbidden();

    // Exact cost calculation (1000 input * 0.002 + 500 output * 0.006 = 0.005000) & SSE streaming
    Http::fake([
        'api.openai.com/*' => Http::response([
            'model' => 'gpt-4o-custom',
            'choices' => [['message' => ['content' => 'Streamed cost test OK']]],
            'usage' => ['prompt_tokens' => 1000, 'completion_tokens' => 500],
        ], 200),
    ]);

    $streamRes = $this->actingAs($merchantA)->post('http://cost-alpha.sannafly.test/admin/ai/stream', [
        'message' => 'Test streaming and cost',
    ]);
    $streamRes->assertOk();
    $content = $streamRes->streamedContent();
    expect($content)->toContain('event: delta');
    expect($content)->toContain('event: done');
    expect($content)->toContain('Streamed cost test OK');

    $usageRow = AiUsageRecord::query()
        ->where('tenant_id', $tenantA->id)
        ->where('agent_key', 'merchant_assistant')
        ->firstOrFail();
    expect((float) $usageRow->estimated_cost)->toBe(0.005);

    // Cross-tenant approval hijacking is rejected
    $approvalA = AiApprovalRequest::query()->create([
        'tenant_id' => $tenantA->id,
        'user_id' => $merchantA->id,
        'agent_key' => 'merchant_assistant',
        'tool_name' => 'suggest_discount',
        'action_title' => 'Coupon',
        'arguments' => ['code' => 'ALPHA10', 'type' => 'percentage', 'value' => 10],
        'status' => AiApprovalRequest::STATUS_PENDING,
        'confirmation_token' => 'cross-tenant-token-1',
        'expires_at' => now()->addMinutes(15),
    ]);

    $this->actingAs($merchantB)->postJson("http://cost-beta.sannafly.test/admin/ai/approvals/{$approvalA->id}/approve")
        ->assertStatus(422);

    // Customer shopping agent cannot execute privileged merchant/admin tools even if invoked
    $customerAgent = AiAgent::query()->where('key', 'customer_shopping')->firstOrFail();
    $denied = app(TenantContext::class)->runForTenant($tenantA, fn () => app(AiToolRegistry::class)->dispatch(
        'get_platform_revenue',
        [],
        new AiToolContext($customerAgent, $tenantA)
    ));
    expect($denied['ok'])->toBeFalse();
});
