<?php

namespace App\Models;

use App\Models\Concerns\HasContactName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RequestParty extends Model
{
    use HasContactName, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'domain_request_id',
        'contact_id',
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'domain_request_id' => 'integer',
            'contact_id' => 'integer',
        ];
    }

    public function requestPartyRoles(): HasMany
    {
        return $this->hasMany(RequestPartyRole::class);
    }

    public function domainRequest(): BelongsTo
    {
        return $this->belongsTo(DomainRequest::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }
}
