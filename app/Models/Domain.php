<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Domain extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'registration_request_id',
        'customer_id',
        'label',
        'domain_extension_id',
        'registered_at',
        'expires_at',
        'registrar_name',
        'dns_active',
        'deleted_from_registry_at',
        'deleted_from_registry_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'registration_request_id' => 'integer',
            'customer_id' => 'integer',
            'domain_extension_id' => 'integer',
            'registered_at' => 'datetime',
            'expires_at' => 'datetime',
            'dns_active' => 'boolean',
            'deleted_from_registry_at' => 'datetime',
            'deleted_from_registry_by' => 'integer',
        ];
    }

    /**
     * The name with its extension, e.g. "alfapro.rs".
     */
    public function fullName(): string
    {
        return "{$this->label}.{$this->domainExtension->name}";
    }

    public function domainRoles(): HasMany
    {
        return $this->hasMany(DomainRole::class);
    }

    public function registrationRequest(): BelongsTo
    {
        return $this->belongsTo(DomainRequest::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function domainExtension(): BelongsTo
    {
        return $this->belongsTo(DomainExtension::class);
    }

    public function deletedFromRegistryBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_from_registry_by');
    }
}
