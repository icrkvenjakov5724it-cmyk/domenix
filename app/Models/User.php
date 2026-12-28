<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Names of the roles shown to users.
     */
    public const ROLE_LABELS = [
        'client' => 'Klijent',
        'operator' => 'Operater',
        'admin' => 'Administrator',
    ];

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'client',
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'customer_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Determine if the user submitted, processed or changed something that must keep their name.
     */
    public function hasHistory(): bool
    {
        return DomainRequest::where('submitted_by', $this->id)->exists()
            || ProcessingLog::where('user_id', $this->id)->exists()
            || Contact::where('updated_by', $this->id)->exists()
            || Domain::where('deleted_from_registry_by', $this->id)->exists();
    }

    public function stateLabel(): string
    {
        return $this->is_active ? 'Aktivan' : 'Neaktivan';
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role];
    }

    public function isClient(): bool
    {
        return $this->role === 'client';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
