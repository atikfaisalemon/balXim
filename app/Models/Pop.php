<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pop extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'is_main',
        'manager_name',
        'phone',
        'email',
        'address',
        'permissions',
        'is_active',
        'zone_id',
        'parent_id',
        'pop_type',
        'router_id',
        'manager_id',
        'mac_require',
        'mac_auth',
        'uplink_type',
        'core_color',
        'uplink_length',
        'latitude',
        'longitude',
        'customer_prefix',
        'enable_expiry',
        'is_store',
        'store_name',
        'remarks',
    ];

    protected $casts = [
        'is_main' => 'boolean',
        'is_active' => 'boolean',
        'permissions' => 'array',
        'mac_require' => 'boolean',
        'mac_auth' => 'boolean',
        'enable_expiry' => 'boolean',
        'is_store' => 'boolean',
        'uplink_length' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (Pop $pop) {
            if ($pop->is_main) {
                // Demote all other POPs so there is always only one Main POP
                static::where('id', '!=', $pop->id ?? 0)
                    ->where('is_main', true)
                    ->update(['is_main' => false]);
            }
        });

        static::saved(function (Pop $pop) {
            // When a POP is linked to a Zone (Owner), ensure the Zone is associated with this POP
            if ($pop->zone_id) {
                $mainPopId = static::where('is_main', true)->value('id');
                Zone::where('id', $pop->zone_id)
                    ->where(function ($q) use ($mainPopId) {
                        $q->whereNull('pop_id')
                            ->orWhere('pop_id', $mainPopId);
                    })
                    ->update(['pop_id' => $pop->id]);
            }
        });

        static::deleting(function (Pop $pop) {
            if ($pop->is_main) {
                throw new \Exception('The Main POP cannot be deleted.');
            }
        });
    }

    /**
     * Authentic maXim POP types
     */
    public const POP_TYPES = [
        'pop' => 'POP',
        'NOC' => 'NOC',
        'PoP' => 'PoP (for DIS)',
        'DC' => 'DC',
        'area' => 'AREA',
        'vlan' => 'VLAN',
        'largebox' => 'Large Box',
        'smallbox' => 'Small Box',
        'bamboo' => 'Bamboo',
    ];

    /**
     * 12 fiber core colors
     */
    public const CORE_COLORS = [
        'blue' => 'Blue',
        'orange' => 'Orange',
        'green' => 'Green',
        'brown' => 'Brown',
        'slate' => 'Slate',
        'white' => 'White',
        'red' => 'Red',
        'black' => 'Black',
        'yellow' => 'Yellow',
        'violet' => 'Violet',
        'rose' => 'Rose',
        'aqua' => 'Aqua',
    ];

    /**
     * Catalog of granular permissions available for selective assignment.
     *
     * @var array<string, string>
     */
    public const PERMISSIONS = [
        'create_subscribers' => 'Create New Subscribers',
        'edit_subscribers' => 'Edit Subscribers',
        'delete_subscribers' => 'Delete Subscribers',
        'change_password' => 'Change PPPoE Password',
        'grant_grace_time' => 'Grant Grace Period',
        'renew_subscribers' => 'Renew / Recharge Accounts',
        'check_laser' => 'Check Optical Fiber Laser Power',
        'collect_payments' => 'Collect Payments & Issue Receipts',
        'manage_routers' => 'Manage MikroTik Routers',
        'manage_olts' => 'Manage OLTs and ONUs',
        'manage_packages' => 'Manage Internet Packages',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function subscribers()
    {
        return $this->hasMany(Subscriber::class);
    }

    public function zones()
    {
        return $this->hasMany(Zone::class);
    }

    public function boxes()
    {
        return $this->hasMany(DistributionBox::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Pop::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Pop::class, 'parent_id');
    }

    public function router()
    {
        return $this->belongsTo(Router::class, 'router_id');
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function getOwnerLabelAttribute(): string
    {
        return $this->zone?->name ?? 'Signal Icon';
    }

    public function getOwnerNameAttribute(): ?string
    {
        return $this->zone?->name ?? ($this->is_main ? 'Signal Icon' : null);
    }

    public function getRouterLabelAttribute(): string
    {
        if (! $this->router) {
            return '-';
        }

        return "{$this->router->name} [{$this->router->ip_address}]";
    }

    public function getMacAuthLabelAttribute(): string
    {
        return $this->mac_auth ? 'On' : 'Off';
    }

    public function isMain(): bool
    {
        return (bool) $this->is_main;
    }

    /**
     * Check if this POP has a specific permission.
     * Main POP inherently possesses all rights.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->isMain()) {
            return true;
        }

        $perms = $this->permissions ?? [];

        return in_array($permission, $perms, true);
    }
}
