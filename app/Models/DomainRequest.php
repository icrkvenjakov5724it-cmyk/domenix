<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DomainRequest extends Model
{
    use HasFactory;

    /**
     * Statuses of requests that are not finished yet.
     */
    public const IN_PROGRESS_STATUSES = ['submitted', 'ready', 'forwarded'];

    /**
     * Names of the statuses shown to users.
     */
    public const STATUS_LABELS = [
        'submitted' => 'Podnet',
        'ready' => 'Spreman za prosleđivanje',
        'forwarded' => 'Prosleđen',
        'registered' => 'Registrovan',
        'renewed' => 'Produžen',
        'rejected' => 'Odbijen',
        'failed' => 'Registracija neuspešna',
    ];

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

    public function statusLabel(): string
    {
        if ($this->type === 'renewal' && $this->status === 'failed') {
            return 'Produženje neuspešno';
        }

        return self::STATUS_LABELS[$this->status];
    }

    /**
     * The requested domain name with its extension, e.g. "alfapro.rs". Only registrations have one.
     */
    public function fullName(): string
    {
        return "{$this->domain_label}.{$this->domainExtension->name}";
    }

    /**
     * Unfinished requests for the given domain name.
     *
     * @param  Builder<DomainRequest>  $query
     */
    public function scopeInProgressFor(Builder $query, string $label, DomainExtension $extension): void
    {
        $query->where('domain_label', $label)
            ->where('domain_extension_id', $extension->id)
            ->whereIn('status', self::IN_PROGRESS_STATUSES);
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
