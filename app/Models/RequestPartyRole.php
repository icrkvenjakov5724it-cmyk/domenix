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
     * Names of the given roles, e.g. "Registrant, Finansijski kontakt".
     *
     * @param  iterable<string>  $roles
     */
    public static function labels(iterable $roles): string
    {
        return collect($roles)->map(fn (string $role) => self::ROLE_LABELS[$role] ?? $role)->implode(', ');
    }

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
