<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class RequestSnapshot extends Model
{
    use HasFactory;

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'domain_request_id',
        'kind',
        'payload',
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
            'payload' => 'array',
            'created_at' => 'timestamp',
        ];
    }

    /**
     * The contacts from the snapshot, as unsaved copies that are shown like those of the request.
     *
     * @return Collection<int, RequestParty>
     */
    public function parties(): Collection
    {
        return collect($this->payload['parties'])->map(
            fn (array $party) => (new RequestParty(Arr::except($party, 'roles')))->setRelation(
                'requestPartyRoles',
                collect($party['roles'])->map(fn (string $role) => new RequestPartyRole(['role' => $role])),
            ),
        );
    }

    /**
     * The expiry dates from the snapshot of a renewal, by the names shown to users; only the old one is sent.
     *
     * @param  bool  $renewed  Until the domain is renewed, the new date is only what the client asked for.
     * @return array<string, string>
     */
    public function renewalDates(bool $renewed): array
    {
        return array_map(fn (string $time) => Carbon::parse($time)->format('d.m.Y.'), array_filter([
            'Postojeći istek' => $this->payload['expires_at'],
            ($renewed ? 'Novi istek' : 'Traženi novi istek') => $this->payload['new_expires_at'] ?? null,
        ]));
    }

    public function domainRequest(): BelongsTo
    {
        return $this->belongsTo(DomainRequest::class);
    }
}
