<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'name',
        'name_ar',
        'slug',
        'description',
        'description_ar',
        'monthly_price',
        'yearly_price',
        'currency',
        'trial_days',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'decimal:2',
            'yearly_price' => 'decimal:2',
            'trial_days' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function featureValue(string $key, mixed $default = null): mixed
    {
        $feature = $this->relationLoaded('features')
            ? $this->features->firstWhere('key', $key)
            : $this->features()->where('key', $key)->first();

        return $feature ? $feature->value : $default;
    }

    public function limitFor(string $key, int $default = -1): int
    {
        $val = $this->featureValue($key);

        return $val !== null && is_numeric($val) ? (int) $val : $default;
    }

    public function hasFeature(string $key): bool
    {
        $val = $this->featureValue($key);

        return in_array(strtolower((string) $val), ['1', 'true', 'yes'], true);
    }
}
