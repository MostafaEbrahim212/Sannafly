<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 80)->unique();
            $table->string('driver', 40); // openai, gemini, anthropic, openai_compatible
            $table->string('base_url', 255)->nullable();
            $table->text('api_key')->nullable(); // encrypted via model cast
            $table->string('default_model', 120)->nullable();
            $table->foreignId('fallback_provider_id')->nullable()->constrained('ai_providers')->nullOnDelete();
            $table->boolean('is_active')->default(false);
            $table->unsignedSmallInteger('timeout_seconds')->default(45);
            $table->unsignedTinyInteger('max_retries')->default(2);
            $table->json('settings')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_health_status', 32)->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_models', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ai_provider_id')->constrained('ai_providers')->cascadeOnDelete();
            $table->string('model_id', 120);
            $table->string('display_name', 120);
            $table->boolean('supports_tools')->default(true);
            $table->boolean('supports_vision')->default(false);
            $table->boolean('supports_streaming')->default(true);
            $table->boolean('supports_embeddings')->default(false);
            $table->unsignedInteger('context_window')->default(128000);
            $table->decimal('input_cost_per_1k', 10, 6)->default(0);
            $table->decimal('output_cost_per_1k', 10, 6)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['ai_provider_id', 'model_id']);
        });

        Schema::create('ai_agents', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('name', 120);
            $table->string('name_ar', 120)->nullable();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->string('scope', 32); // merchant, super_admin, customer, support, platform
            $table->foreignId('ai_provider_id')->nullable()->constrained('ai_providers')->nullOnDelete();
            $table->foreignId('fallback_provider_id')->nullable()->constrained('ai_providers')->nullOnDelete();
            $table->string('model_id', 120)->nullable();
            $table->text('system_prompt');
            $table->decimal('temperature', 3, 2)->default(0.30);
            $table->unsignedInteger('max_tokens')->default(2048);
            $table->json('allowed_tools')->nullable();
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ai_conversations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('session_token', 100)->nullable()->index();
            $table->foreignId('ai_agent_id')->constrained('ai_agents')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('summary')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'ai_agent_id', 'user_id']);
        });

        Schema::create('ai_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ai_conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('role', 20); // system, user, assistant, tool
            $table->longText('content');
            $table->json('tool_calls')->nullable();
            $table->json('tool_results')->nullable();
            $table->foreignId('ai_provider_id')->nullable()->constrained('ai_providers')->nullOnDelete();
            $table->string('model_id', 120)->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->decimal('estimated_cost', 12, 6)->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->string('status', 20)->default('completed');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['ai_conversation_id', 'created_at']);
        });

        Schema::create('ai_tool_executions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('ai_conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
            $table->foreignId('ai_message_id')->nullable()->constrained('ai_messages')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('agent_key', 64);
            $table->string('tool_name', 80);
            $table->json('arguments')->nullable();
            $table->json('result')->nullable();
            $table->string('status', 32)->default('success'); // success, failed, denied, pending_approval
            $table->unsignedInteger('execution_time_ms')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'agent_key', 'created_at']);
        });

        Schema::create('ai_usage_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->string('agent_key', 64);
            $table->string('provider_slug', 80)->nullable();
            $table->string('period', 16); // e.g. 2026-11
            $table->unsignedInteger('requests_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedBigInteger('input_tokens')->default(0);
            $table->unsignedBigInteger('output_tokens')->default(0);
            $table->decimal('estimated_cost', 12, 6)->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'agent_key', 'period']);
        });

        Schema::create('ai_approval_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ai_conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
            $table->string('agent_key', 64);
            $table->string('tool_name', 80);
            $table->string('action_title', 200);
            $table->text('action_description')->nullable();
            $table->json('arguments');
            $table->string('status', 24)->default('pending'); // pending, approved, rejected, executed, failed, expired
            $table->string('confirmation_token', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('execution_result')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'expires_at']);
        });

        Schema::create('ai_knowledge_sources', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('source_type', 40)->default('guide'); // faq, guide, policy, troubleshooting, document
            $table->string('locale', 10)->default('en');
            $table->longText('content');
            $table->string('status', 24)->default('pending'); // pending, indexed, failed
            $table->unsignedInteger('chunks_count')->default(0);
            $table->timestamp('indexed_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active', 'status']);
        });

        Schema::create('ai_knowledge_chunks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ai_knowledge_source_id')->constrained('ai_knowledge_sources')->cascadeOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->unsignedInteger('chunk_index');
            $table->text('content');
            $table->text('keywords')->nullable();
            $table->json('embedding')->nullable();
            $table->unsignedInteger('token_estimate')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'ai_knowledge_source_id']);
        });

        Schema::create('ai_automations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('ai_agent_id')->constrained('ai_agents')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('name_ar', 160)->nullable();
            $table->text('prompt');
            $table->string('schedule_cron', 64)->default('0 9 * * *');
            $table->string('trigger_type', 32)->default('schedule');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->foreignId('notify_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'is_active', 'next_run_at']);
        });

        Schema::create('ai_automation_executions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ai_automation_id')->constrained('ai_automations')->cascadeOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->string('status', 24)->default('running'); // running, completed, failed
            $table->text('summary')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamps();
        });

        Schema::create('ai_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('agent_key', 64)->nullable();
            $table->string('event', 100);
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'agent_key', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_audit_logs');
        Schema::dropIfExists('ai_automation_executions');
        Schema::dropIfExists('ai_automations');
        Schema::dropIfExists('ai_knowledge_chunks');
        Schema::dropIfExists('ai_knowledge_sources');
        Schema::dropIfExists('ai_approval_requests');
        Schema::dropIfExists('ai_usage_records');
        Schema::dropIfExists('ai_tool_executions');
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
        Schema::dropIfExists('ai_agents');
        Schema::dropIfExists('ai_models');
        Schema::dropIfExists('ai_providers');
    }
};
