<?php

namespace App\Services\AI\Tools;

interface AiToolInterface
{
    public const RISK_READ = 'read';

    public const RISK_LOW_WRITE = 'low_write';

    public const RISK_SENSITIVE = 'sensitive';

    public function name(): string;

    public function description(): string;

    /**
     * JSON Schema for tool arguments.
     *
     * @return array<string, mixed>
     */
    public function parameters(): array;

    /**
     * One of: merchant, super_admin, customer, support, platform.
     */
    public function scope(): string;

    /**
     * One of: read, low_write, sensitive.
     */
    public function riskLevel(): string;

    public function requiredPermission(): ?string;

    /**
     * Execute the tool with validated arguments and trusted context.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function execute(array $arguments, AiToolContext $context): array;
}
