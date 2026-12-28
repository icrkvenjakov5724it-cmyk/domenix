<?php

namespace Tests\Unit;

use App\Models\DomainRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class DomainRequestTransitionTest extends TestCase
{
    private const ALLOWED = [
        'registration' => [
            'submitted→ready',
            'submitted→rejected',
            'ready→submitted',
            'ready→forwarded',
            'forwarded→registered',
            'forwarded→failed',
        ],
        'renewal' => [
            'submitted→forwarded',
            'submitted→rejected',
            'forwarded→renewed',
            'forwarded→failed',
        ],
    ];

    /**
     * Every pair of statuses is tried, so nothing beyond the listed transitions is allowed.
     */
    #[TestWith(['registration'])]
    #[TestWith(['renewal'])]
    public function test_only_the_listed_transitions_are_allowed(string $type): void
    {
        $statuses = array_keys(DomainRequest::STATUS_LABELS);
        $allowed = [];

        foreach ($statuses as $from) {
            foreach ($statuses as $to) {
                if ($this->request($type, $from)->canTransitionTo($to)) {
                    $allowed[] = "{$from}→{$to}";
                }
            }
        }

        $this->assertEqualsCanonicalizing(self::ALLOWED[$type], $allowed);
    }

    #[TestWith(['registration', 'ready', 'rejected'])]
    #[TestWith(['registration', 'rejected', 'submitted'])]
    #[TestWith(['registration', 'submitted', 'forwarded'])]
    #[TestWith(['registration', 'submitted', 'submitted'])]
    #[TestWith(['registration', 'forwarded', 'ready'])]
    #[TestWith(['registration', 'forwarded', 'renewed'])]
    #[TestWith(['renewal', 'submitted', 'ready'])]
    #[TestWith(['renewal', 'forwarded', 'registered'])]
    #[TestWith(['registration', 'submitted', 'unknown'])]
    public function test_forbidden_transition(string $type, string $from, string $to): void
    {
        $this->assertFalse($this->request($type, $from)->canTransitionTo($to));
    }

    #[TestWith(['registered'])]
    #[TestWith(['renewed'])]
    #[TestWith(['rejected'])]
    #[TestWith(['failed'])]
    public function test_final_status_has_no_transitions(string $final): void
    {
        foreach (array_keys(DomainRequest::TYPE_LABELS) as $type) {
            foreach (array_keys(DomainRequest::STATUS_LABELS) as $status) {
                $this->assertFalse($this->request($type, $final)->canTransitionTo($status), "{$type}: {$final}→{$status}");
            }
        }
    }

    private function request(string $type, string $status): DomainRequest
    {
        return new DomainRequest(['type' => $type, 'status' => $status]);
    }
}
