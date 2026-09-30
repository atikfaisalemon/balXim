<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Olt extends Model
{
    protected $fillable = [
        'name',
        'brand',
        'ip_address',
        'snmp_community',
        'snmp_port',
        'telnet_ssh_port',
        'username',
        'password',
        'is_active',
        'last_polled_at',
        'description',
    ];

    protected $casts = [
        'snmp_port' => 'integer',
        'telnet_ssh_port' => 'integer',
        'is_active' => 'boolean',
        'last_polled_at' => 'datetime',
    ];

    public function onus()
    {
        return $this->hasMany(Onu::class);
    }
}
