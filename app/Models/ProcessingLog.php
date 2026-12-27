<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcessingLog extends Model
{
    use HasFactory;

    /**
     * Names of the actions shown to users.
     */
    public const ACTION_LABELS = [
        'submitted' => 'Zahtev podnet',
        'ready' => 'Zahtev pripremljen za slanje',
        'forwarded' => 'Zahtev prosleđen registru',
        'registered' => 'Registracija potvrđena',
        'renewed' => 'Produženje potvrđeno',
        'rejected' => 'Zahtev odbijen',
        'failed' => 'Registar nije izvršio zahtev',
    ];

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
        'user_id',
        'action',
        'from_status',
        'to_status',
        'note',
        'changes',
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
            'user_id' => 'integer',
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }

    public function domainRequest(): BelongsTo
    {
        return $this->belongsTo(DomainRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
