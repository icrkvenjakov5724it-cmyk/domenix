<?php

namespace App\Models;

use App\Services\SnapshotRecorder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Domain extends Model
{
    use HasFactory;

    /**
     * Names of the statuses shown to users.
     */
    public const STATUS_LABELS = [
        'active' => 'Aktivan',
        'grace' => 'Istekao, grace period',
        'pending_deletion' => 'Čeka brisanje',
        'deleted' => 'Obrisan',
    ];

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

    /**
     * The status is not stored: it follows from the dates.
     */
    public function status(): string
    {
        return match (true) {
            $this->deleted_from_registry_at !== null => 'deleted',
            now() < $this->expires_at => 'active',
            now() < $this->expires_at->addDays(config('domenix.grace_days')) => 'grace',
            default => 'pending_deletion',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status()];
    }

    /**
     * Domains with the given status; the same rules as in status().
     *
     * @param  Builder<Domain>  $query
     */
    public function scopeWithStatus(Builder $query, string $status): void
    {
        $now = now();
        $graceStart = now()->subDays(config('domenix.grace_days'));

        match ($status) {
            'deleted' => $query->whereNotNull('deleted_from_registry_at'),
            'active' => $query->whereNull('deleted_from_registry_at')->where('expires_at', '>', $now),
            'grace' => $query->whereNull('deleted_from_registry_at')
                ->where('expires_at', '<=', $now)
                ->where('expires_at', '>', $graceStart),
            'pending_deletion' => $query->whereNull('deleted_from_registry_at')->where('expires_at', '<=', $graceStart),
        };
    }

    /**
     * The registration that created the domain and all of its renewals.
     *
     * @return Builder<DomainRequest>
     */
    public function requests(): Builder
    {
        return DomainRequest::where(fn (Builder $query) => $query
            ->where('id', $this->registration_request_id)
            ->orWhere('domain_id', $this->id));
    }

    public function hasOpenRenewal(): bool
    {
        return DomainRequest::where('domain_id', $this->id)
            ->where('type', 'renewal')
            ->whereIn('status', DomainRequest::IN_PROGRESS_STATUSES)
            ->exists();
    }

    /**
     * What the registrar was sent last.
     */
    public function lastSentSnapshot(): ?RequestSnapshot
    {
        return RequestSnapshot::where('kind', 'sent')
            ->whereIn('domain_request_id', $this->requests()->select('id'))
            ->latest('created_at')
            ->latest('id')
            ->first();
    }

    /**
     * The current contacts from the directory, as unsaved copies that are shown like those of a request.
     *
     * @return Collection<int, RequestParty>
     */
    public function parties(): Collection
    {
        return $this->domainRoles->sortBy('id')->groupBy('contact_id')->map(
            fn (Collection $roles) => (new RequestParty($roles->first()->contact->partyData()))
                ->setRelation('requestPartyRoles', $roles),
        )->values();
    }

    /**
     * The current billing contact.
     */
    public function payer(): Contact
    {
        return $this->domainRoles()->where('role', 'billing')->sole()->contact;
    }

    /**
     * Determine if the directory now has other data than the registrar was sent.
     */
    public function differsFrom(RequestSnapshot $sent): bool
    {
        $byRole = fn (Collection $parties) => array_map(
            fn (string $role) => $parties
                ->first(fn (RequestParty $party) => $party->requestPartyRoles->contains('role', $role))
                ?->only(Contact::PARTY_FIELDS),
            SnapshotRecorder::SENT_ROLES,
        );

        return $byRole($this->parties()) !== $byRole($sent->parties());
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
