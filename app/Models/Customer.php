<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    /**
     * Names of the customer types shown to users.
     */
    public const TYPE_LABELS = [
        'individual' => 'Fizičko lice',
        'company' => 'Pravno lice',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'type',
        'name',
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
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type];
    }

    /**
     * Determine if the customer has users, contacts, requests or domains.
     */
    public function isInUse(): bool
    {
        return $this->users()->exists()
            || $this->contacts()->exists()
            || $this->domainRequests()->exists()
            || $this->domains()->exists();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function domainRequests(): HasMany
    {
        return $this->hasMany(DomainRequest::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }
}
