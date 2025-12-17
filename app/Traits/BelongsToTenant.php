<?php

namespace App\Traits;

use App\Models\Tenant;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant as BaseBelongsToTenant;

trait BelongsToTenant
{
    use BaseBelongsToTenant;

    /**
     * Get the tenant that this model belongs to.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Scope a query to only include models for the current tenant.
     */
    public function scopeForCurrentTenant($query)
    {
        return $query->where('tenant_id', tenant('id'));
    }

    /**
     * Scope a query to a specific tenant.
     */
    public function scopeForTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }
}