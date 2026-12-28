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
     * Names of the request types shown to users.
     */
    public const TYPE_LABELS = [
        'registration' => 'Registracija',
        'renewal' => 'Produženje',
    ];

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
     * Statuses that may follow each status, by request type. Statuses that are not listed are final.
     */
    private const ALLOWED_TRANSITIONS = [
        'registration' => [
            'submitted' => ['ready', 'rejected'],
            'ready' => ['submitted', 'forwarded'],
            'forwarded' => ['registered', 'failed'],
        ],
        'renewal' => [
            'submitted' => ['forwarded', 'rejected'],
            'forwarded' => ['renewed', 'failed'],
        ],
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

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type];
    }

    /**
     * The name of the given status of this request, by default of the current one.
     */
    public function statusLabel(?string $status = null): string
    {
        $status ??= $this->status;

        if ($this->type === 'renewal' && $status === 'failed') {
            return 'Produženje neuspešno';
        }

        return self::STATUS_LABELS[$status] ?? $status;
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::ALLOWED_TRANSITIONS[$this->type][$this->status] ?? [], true);
    }

    /**
     * Only for registrations; a renewal is sent to the registrar without a review, and in another way.
     */
    public function canBeForwarded(): bool
    {
        return $this->type === 'registration' && $this->canTransitionTo('forwarded');
    }

    /**
     * Contacts and name servers may be corrected until the review is finished; a renewal has neither.
     */
    public function canBeCorrected(): bool
    {
        return $this->type === 'registration' && $this->status === 'submitted';
    }

    /**
     * Load everything that the page of a single request shows.
     */
    public function loadDetails(): static
    {
        return $this->load([
            'submittedBy',
            'requestParties' => fn ($query) => $query->orderBy('id'),
            'requestParties.requestPartyRoles',
            'requestNameServers' => fn ($query) => $query->orderBy('position'),
            'processingLogs' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
            'processingLogs.user',
        ]);
    }

    /**
     * What the client asked for when submitting the renewal; null for registrations.
     */
    public function renewalSnapshot(): ?RequestSnapshot
    {
        return $this->type === 'renewal'
            ? $this->requestSnapshots()->where('kind', 'submitted')->first()
            : null;
    }

    /**
     * The period from 1 to 10 years in words, e.g. "2 godine".
     */
    public static function yearsLabel(int $years): string
    {
        return $years.' '.($years >= 2 && $years <= 4 ? 'godine' : 'godina');
    }

    /**
     * The domain name with its extension, e.g. "alfapro.rs". A renewal has the name of its domain.
     */
    public function fullName(): string
    {
        return $this->type === 'renewal'
            ? $this->domain->fullName()
            : "{$this->domain_label}.{$this->domainExtension->name}";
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

    /**
     * The domain that a renewal extends.
     */
    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    public function domainExtension(): BelongsTo
    {
        return $this->belongsTo(DomainExtension::class);
    }
}
