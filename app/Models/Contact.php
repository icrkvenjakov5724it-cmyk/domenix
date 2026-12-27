<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    use HasFactory;

    /**
     * Names of the contact types shown to users.
     */
    public const TYPE_LABELS = Customer::TYPE_LABELS;

    /**
     * The fields that a request keeps as its own copy.
     */
    public const PARTY_FIELDS = [
        'type',
        'first_name',
        'last_name',
        'company_name',
        'registration_number',
        'street',
        'city',
        'postal_code',
        'country',
        'email',
        'phone',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'customer_id',
        'type',
        'first_name',
        'last_name',
        'company_name',
        'registration_number',
        'street',
        'city',
        'postal_code',
        'country',
        'email',
        'phone',
        'updated_by',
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
            'updated_by' => 'integer',
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type];
    }

    public function isCompany(): bool
    {
        return $this->type === 'company';
    }

    public function personName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * The company name for companies that have one, otherwise the person's name.
     */
    public function displayName(): string
    {
        return $this->isCompany() && $this->company_name ? $this->company_name : $this->personName();
    }

    /**
     * Companies by their name, individuals by their first and last name.
     *
     * @param  Builder<Contact>  $query
     */
    public function scopeOrderedByName(Builder $query): void
    {
        $query->orderByRaw("CASE WHEN type = 'company' THEN COALESCE(company_name, first_name) ELSE first_name END")
            ->orderBy('last_name')
            ->orderBy('id');
    }

    /**
     * The data that a request keeps as its own copy.
     *
     * @return array<string, string|null>
     */
    public function partyData(): array
    {
        return $this->only(self::PARTY_FIELDS);
    }

    /**
     * Determine if the contact is referenced by a request or a domain.
     */
    public function isInUse(): bool
    {
        return $this->requestParties()->exists() || $this->domainRoles()->exists();
    }

    public function requestParties(): HasMany
    {
        return $this->hasMany(RequestParty::class);
    }

    public function domainRoles(): HasMany
    {
        return $this->hasMany(DomainRole::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
