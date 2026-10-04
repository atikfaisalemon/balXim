<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Router extends Model
{
    protected $fillable = [
        'name',
        'ip_address',
        'api_port',
        'username',
        'password',
        'use_ssl',
        'is_active',
        'routeros_version',
        'identity',
        'last_connected_at',
        'description',
    ];

    protected $casts = [
        'api_port' => 'integer',
        'use_ssl' => 'boolean',
        'is_active' => 'boolean',
        'last_connected_at' => 'datetime',
    ];

    public function subscribers()
    {
        return $this->hasMany(Subscriber::class);
    }

    public function unauthorizedCustomers()
    {
        return $this->hasMany(UnauthorizedCustomer::class);
    }
}
