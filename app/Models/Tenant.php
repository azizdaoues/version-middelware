<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = [
        'name',
        'subdomain',
        'database',
        'folder_path',
        'is_active',
        'email',
        'password',
        'subscription_expire_at'
 ];

    protected $casts = [
        'is_active' => 'boolean',
        'subscription_expire_at' => 'datetime',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
