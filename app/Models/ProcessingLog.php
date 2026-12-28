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
        'ready' => 'Označen kao spreman za prosleđivanje',
        'returned' => 'Vraćen na pregled',
        'rejected' => 'Zahtev odbijen',
        'corrected' => 'Podaci ispravljeni',
        'forwarded' => 'Prosleđen registru',
        'forward_failed' => 'Neuspešno prosleđivanje',
        'outcome_failed' => 'Neuspešno preuzimanje ishoda',
        'registered' => 'Registracija uspešna',
        'failed' => 'Registracija neuspešna',
        'renewed' => 'Produženje uspešno',
        'renewal_failed' => 'Produženje neuspešno',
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

    /**
     * The recorded corrections as "Polje: staro → novo", grouped by the roles of the corrected contact.
     *
     * @return list<array{title: string|null, lines: list<string>}>
     */
    public function changeGroups(): array
    {
        $line = fn (string $label, ?string $old, ?string $new) => "{$label}: ".($old ?: '—').' → '.($new ?: '—');
        // Inside the model, $this->changes is Eloquent's own property and not the column.
        $changes = $this->getAttribute('changes') ?? [];
        $groups = [];

        foreach ($changes['parties'] ?? [] as $party) {
            $lines = [];

            foreach ($party['fields'] as $field => ['old' => $old, 'new' => $new]) {
                if ($field === 'type') {
                    [$old, $new] = [Contact::TYPE_LABELS[$old] ?? $old, Contact::TYPE_LABELS[$new] ?? $new];
                }

                $lines[] = $line(Contact::FIELD_LABELS[$field] ?? $field, $old, $new);
            }

            $groups[] = ['title' => RequestPartyRole::labels($party['roles']), 'lines' => $lines];
        }

        if (isset($changes['name_servers'])) {
            ['old' => $old, 'new' => $new] = $changes['name_servers'];
            $groups[] = ['title' => null, 'lines' => [$line('DNS serveri', implode(', ', $old), implode(', ', $new))]];
        }

        return $groups;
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
