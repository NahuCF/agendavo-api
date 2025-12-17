<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant
{
    use HasUlids, SoftDeletes;

    protected $guarded = [];
    
    protected $casts = [
        'email_verified_at' => 'datetime',
        'verification_code_expires_at' => 'datetime',
    ];
    
    public static function getCustomColumns(): array
    {
        return [
            'company_name',
            'is_profile_completed',
            'id',
            'timezone',
            'verification_code',
            'email_verified_at',
            'verification_code_expires_at',
        ];
    }

    public function users()
    {
        return $this->belongsToMany(User::class)
            ->withPivot('status');
    }
}