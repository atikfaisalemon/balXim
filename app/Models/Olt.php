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
        'snmp_read_community',
        'snmp_port',
        'telnet_ssh_port',
        'username',
        'password',
        'is_active',
        'last_polled_at',
        'description',
        'inventory_snapshot',
        'snmp_monitoring_enabled',
        'onu_synced_at',
        'onu_sync_error',
        'discovered_pon_ports',
    ];

    protected $hidden = ['snmp_community', 'snmp_read_community', 'password'];

    protected $casts = [
        'snmp_read_community' => 'encrypted',
        'snmp_port' => 'integer',
        'telnet_ssh_port' => 'integer',
        'is_active' => 'boolean',
        'last_polled_at' => 'datetime',
        'inventory_snapshot' => 'array',
        'snmp_monitoring_enabled' => 'boolean',
        'onu_synced_at' => 'datetime',
        'discovered_pon_ports' => 'array',
    ];

    public function snmpReadCommunity(): ?string
    {
        return $this->snmp_read_community ?? $this->snmp_community;
    }

    public function onus()
    {
        return $this->hasMany(Onu::class);
    }
}
