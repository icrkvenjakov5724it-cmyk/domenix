<?php

namespace App\Models;

use App\Models\Concerns\HasContactName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    use HasContactName, HasFactory;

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
     * Names of those fields shown to users.
     */
    public const FIELD_LABELS = [
        'type' => 'Tip lica',
        'first_name' => 'Ime',
        'last_name' => 'Prezime',
        'company_name' => 'Naziv firme',
        'registration_number' => 'Matični ili drugi identifikacioni broj',
        'street' => 'Ulica i broj',
        'city' => 'Grad',
        'postal_code' => 'Poštanski broj',
        'country' => 'Država',
        'email' => 'E-adresa',
        'phone' => 'Telefon',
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
