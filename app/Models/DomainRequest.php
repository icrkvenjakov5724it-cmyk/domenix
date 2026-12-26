<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DomainRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'type',
        'status',
        'customer_id',
        'submitted_by',
        'domain_label',
        'domain_extension_id',
        'domain_id',
        'years',
        'rejection_reason',
        'failure_reason',
        'submitted_at',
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
            'customer_id' => 'integer',
            'submitted_by' => 'integer',
            'domain_extension_id' => 'integer',
            'domain_id' => 'integer',
            'years' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function requestParties(): HasMany
    {
        return $this->hasMany(RequestParty::class);
    }

    public function requestPartyRoles(): HasMany
    {
        return $this->hasMany(RequestPartyRole::class);
    }

    public function requestNameServers(): HasMany
    {
        return $this->hasMany(RequestNameServer::class);
    }

    public function requestSnapshots(): HasMany
    {
        return $this->hasMany(RequestSnapshot::class);
    }

    public function processingLogs(): HasMany
    {
        return $this->hasMany(ProcessingLog::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function domainExtension(): BelongsTo
    {
        return $this->belongsTo(DomainExtension::class);
    }
}
