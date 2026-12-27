<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestPartyRole extends Model
{
    use HasFactory;

    /**
     * Names of the roles shown to users; every request has each of them exactly once.
     */
    public const ROLE_LABELS = [
        'registrant' => 'Registrant',
        'admin' => 'Administrativni kontakt',
        'tech' => 'Tehnički kontakt',
        'billing' => 'Finansijski kontakt',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'domain_request_id',
        'role',
        'request_party_id',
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
            'request_party_id' => 'integer',
        ];
    }

    public function domainRequest(): BelongsTo
    {
        return $this->belongsTo(DomainRequest::class);
    }

    public function requestParty(): BelongsTo
    {
        return $this->belongsTo(RequestParty::class);
    }
}
