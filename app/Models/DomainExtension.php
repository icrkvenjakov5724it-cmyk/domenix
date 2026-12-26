<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DomainExtension extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'description',
        'is_active',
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
            'is_active' => 'boolean',
        ];
    }

    /**
     * Determine if the extension is referenced by a request or a domain.
     */
    public function isInUse(): bool
    {
        return $this->domainRequests()->exists() || $this->domains()->exists();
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
