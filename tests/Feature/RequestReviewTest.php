<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\ProcessingLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class RequestReviewTest extends TestCase
{
    use RefreshDatabase;

    private const NOT_ALLOWED = 'Ova radnja nije dozvoljena u trenutnom statusu zahteva.';

    private const REASON = 'Naziv sadrži tuđi zaštićeni znak.';

    private User $milica;

    private DomainRequest $submitted;

    private DomainRequest $ready;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->milica = $this->user('milica.markovic@domenix.test');
        $this->submitted = DomainRequest::where('status', 'submitted')->sole();
        $this->ready = DomainRequest::where('status', 'ready')->sole();
        $this->actingAs($this->milica);
    }

    public function test_operator_marks_a_submitted_request_as_ready(): void
    {
        $this->act('mark-ready', $this->submitted)
            ->assertRedirect(route('review-requests.show', $this->submitted))
            ->assertSessionHas('success', "Zahtev #{$this->submitted->id} je označen kao spreman za prosleđivanje.");

        $this->assertSame('ready', $this->submitted->fresh()->status);
        $this->assertLastLog($this->submitted, 'ready', 'submitted', 'ready', null);
    }

    public function test_operator_returns_a_ready_request_to_review(): void
    {
        $this->act('return-to-review', $this->ready)
            ->assertRedirect(route('review-requests.show', $this->ready))
            ->assertSessionHas('success');

        $this->assertSame('submitted', $this->ready->fresh()->status);
        $this->assertLastLog($this->ready, 'returned', 'ready', 'submitted', null);
    }

    public function test_operator_rejects_a_submitted_request_with_a_reason(): void
    {
        $this->act('reject', $this->submitted, ['rejection_reason' => self::REASON])
            ->assertRedirect(route('review-requests.show', $this->submitted))
            ->assertSessionHas('success');

        $this->assertSame('rejected', $this->submitted->fresh()->status);
        $this->assertSame(self::REASON, $this->submitted->fresh()->rejection_reason);
        $this->assertLastLog($this->submitted, 'rejected', 'submitted', 'rejected', self::REASON);

        $this->actingAs($this->user('marija.petrovic@alfapro.test'))
            ->get(route('registration-requests.show', $this->submitted))
            ->assertSee(['Obrazloženje odbijanja', self::REASON]);
    }

    public function test_rejection_needs_a_reason_of_10_to_1000_characters(): void
    {
        $invalid = [
            [null, 'Unesite obrazloženje odbijanja.'],
            ['            ', 'Unesite obrazloženje odbijanja.'],
            ['Prekratko', 'Obrazloženje mora da ima najmanje 10 znakova.'],
            [str_repeat('š', 1001), 'Obrazloženje može da ima najviše 1000 znakova.'],
            [['Naziv nije dozvoljen.'], 'Obrazloženje nije ispravno.'],
        ];

        foreach ($invalid as [$reason, $message]) {
            $this->act('reject', $this->submitted, ['rejection_reason' => $reason])
                ->assertSessionHasErrors(['rejection_reason' => $message]);
            $this->assertUnchanged($this->submitted);
        }
    }

    public function test_line_break_in_the_reason_counts_as_one_character(): void
    {
        $this->act('reject', $this->submitted, ['rejection_reason' => str_repeat('a', 499)."\r\n".str_repeat('b', 500)])
            ->assertSessionHasNoErrors();

        $this->assertSame('rejected', $this->submitted->fresh()->status);
    }

    public function test_ready_request_may_not_be_rejected(): void
    {
        $this->act('reject', $this->ready, ['rejection_reason' => self::REASON])
            ->assertRedirect(route('review-requests.show', $this->ready))
            ->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);

        $this->assertUnchanged($this->ready);
        $this->assertNull($this->ready->fresh()->rejection_reason);
        $this->get(route('review-requests.show', $this->ready))->assertSee(self::NOT_ALLOWED);
    }

    public function test_other_actions_are_refused_in_a_wrong_status(): void
    {
        $this->act('mark-ready', $this->ready)->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);
        $this->assertUnchanged($this->ready);

        $this->act('return-to-review', $this->submitted)->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);
        $this->assertUnchanged($this->submitted);
    }

    public function test_status_is_not_changed_when_the_log_cannot_be_saved(): void
    {
        ProcessingLog::creating(fn () => throw new RuntimeException('Simulated failure'));

        $this->act('mark-ready', $this->submitted)->assertServerError();

        $this->assertUnchanged($this->submitted);
    }

    public function test_list_shows_requests_that_wait_for_the_operator_by_default(): void
    {
        $forwarded = DomainRequest::factory()->create(['status' => 'forwarded', 'submitted_at' => now()->subYear()]);

        $response = $this->get(route('review-requests.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'Naručilac',
                "#{$this->submitted->id}", 'alfaprodizajn.rs', 'Alfapro IT d.o.o.', 'Registracija', 'bg-blue-100', 'Podnet',
                route('review-requests.show', $this->submitted),
                "#{$this->ready->id}", 'kafedunav.rs', 'Spreman za prosleđivanje',
            ], false);

        $this->assertListed([$this->submitted->id, $this->ready->id, $forwarded->id], $response);
        $this->assertSame(['submitted', 'ready', 'forwarded'], $this->checkedStatuses($response));
    }

    public function test_list_is_filtered_by_status(): void
    {
        $response = $this->get(route('review-requests.index', ['status' => ['rejected', 'failed']]))->assertOk();

        $this->assertListed(DomainRequest::whereIn('status', ['rejected', 'failed'])->pluck('id')->all(), $response);
        $this->assertSame(['rejected', 'failed'], $this->checkedStatuses($response));

        $this->get(route('review-requests.index', ['status' => ['renewed']]))
            ->assertSee('Nema zahteva sa izabranim statusom.');

        // Unknown values are ignored.
        $this->assertListed(
            [$this->submitted->id, $this->ready->id],
            $this->get(route('review-requests.index', ['status' => ['x', ['y']]]))->assertOk(),
        );
    }

    public function test_list_is_paginated_and_keeps_the_filter(): void
    {
        DomainRequest::factory()->count(15)->create(['status' => 'rejected']);

        $first = $this->get(route('review-requests.index', ['status' => ['rejected']]));
        $this->assertCount(15, $first->viewData('domainRequests'));

        $second = $this->get($first->viewData('domainRequests')->nextPageUrl());
        $this->assertCount(1, $second->viewData('domainRequests'));
        $this->assertSame(['rejected'], $this->checkedStatuses($second));
    }

    public function test_request_shows_the_snapshot_and_notes(): void
    {
        // The request may be corrected later; the snapshot keeps what the client submitted.
        $rejected = DomainRequest::where('status', 'rejected')->sole();
        $rejected->requestParties()->where('email', 'office@alfapro.test')->sole()->update(['company_name' => 'Ispravljen naziv d.o.o.']);
        $rejected->requestNameServers()->where('position', 1)->update(['hostname' => 'ns9.primer.rs']);

        $response = $this->get(route('review-requests.show', $rejected))
            ->assertOk()
            ->assertSeeInOrder([
                'Obrazloženje odbijanja', 'Naručilac', 'Alfapro IT d.o.o.', 'alfa-pro.co.rs',
                'Ispravljen naziv d.o.o.', 'ns9.primer.rs',
                'Snimak „podneto“', 'alfa-pro.co.rs', '1 godina', 'Alfapro IT d.o.o.', 'ns1.alfapro.rs',
                'Istorija obrade', 'Napomena', 'Zahtev podnet', 'Zahtev odbijen', 'Milica Marković',
                'Naziv sadrži tuđi zaštićeni znak; potrebna je saglasnost nosioca prava.',
            ]);
        $this->assertStringNotContainsString('Ispravljen naziv', explode('Snimak „podneto“', $response->getContent())[1]);

        $this->actingAs($this->user('marija.petrovic@alfapro.test'))
            ->get(route('registration-requests.show', $rejected))
            ->assertDontSee(['Napomena', 'Snimak „podneto“', 'Radnje']);
    }

    #[TestWith(['submitted', ['mark-ready', 'reject']])]
    #[TestWith(['ready', ['forward', 'return-to-review']])]
    #[TestWith(['forwarded', ['fetch-outcome']])]
    #[TestWith(['rejected', []])]
    #[TestWith(['registered', []])]
    #[TestWith(['failed', []])]
    public function test_only_actions_for_the_current_status_are_offered(string $status, array $offered): void
    {
        $this->submitted->update(['status' => $status]);

        $this->assertOffered($offered, $this->submitted);
    }

    public function test_renewal_may_be_rejected_but_not_marked_as_ready(): void
    {
        $renewal = DomainRequest::factory()->renewal()->create([
            'customer_id' => $this->submitted->customer_id,
            'domain_id' => Domain::where('label', 'alfapro')->sole()->id,
            'domain_label' => null,
            'domain_extension_id' => null,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $this->get(route('review-requests.index'))->assertSeeInOrder(["#{$renewal->id}", 'alfapro.rs', 'Produženje']);
        $this->assertOffered(['reject'], $renewal);
        $this->act('mark-ready', $renewal)->assertSessionHasErrors(['request' => self::NOT_ALLOWED]);
        $this->assertSame('submitted', $renewal->fresh()->status);
    }

    #[TestWith(['marija.petrovic@alfapro.test'])]
    #[TestWith(['admin'])]
    public function test_client_and_admin_have_no_access(string $who): void
    {
        $this->actingAs($who === 'admin' ? User::where('role', 'admin')->firstOrFail() : $this->user($who));

        $this->get(route('review-requests.index'))->assertForbidden();
        $this->get(route('review-requests.show', $this->submitted))->assertForbidden();
        $this->act('mark-ready', $this->submitted)->assertForbidden();
        $this->act('reject', $this->submitted, ['rejection_reason' => self::REASON])->assertForbidden();
        $this->act('return-to-review', $this->ready)->assertForbidden();

        $this->assertUnchanged($this->submitted);
        $this->assertUnchanged($this->ready);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        auth()->logout();

        $this->get(route('review-requests.index'))->assertRedirect(route('login'));
        $this->act('mark-ready', $this->submitted)->assertRedirect(route('login'));
        $this->assertUnchanged($this->submitted);
    }

    private function act(string $action, DomainRequest $request, array $data = []): TestResponse
    {
        return $this->from(route('review-requests.show', $request))
            ->post(route("review-requests.$action", $request), $data);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->sole();
    }

    private function assertLastLog(DomainRequest $request, string $action, string $from, string $to, ?string $note): void
    {
        $log = $request->processingLogs()->latest('id')->first();

        $this->assertSame(
            [$action, $from, $to, $this->milica->id, $note],
            [$log->action, $log->from_status, $log->to_status, $log->user_id, $log->note],
        );
        $this->assertEqualsWithDelta(now()->timestamp, $log->created_at->timestamp, 5);
    }

    /**
     * The status is as it was before the action, and nothing was added to the history.
     */
    private function assertUnchanged(DomainRequest $request): void
    {
        $this->assertSame($request->status, $request->fresh()->status);
        $this->assertSame($request->status === 'ready' ? 2 : 1, $request->processingLogs()->count());
    }

    private function assertListed(array $ids, TestResponse $response): void
    {
        $this->assertEqualsCanonicalizing($ids, $response->viewData('domainRequests')->pluck('id')->all());
    }

    private function assertOffered(array $offered, DomainRequest $request): void
    {
        $response = $this->get(route('review-requests.show', $request))->assertOk();

        foreach (['mark-ready', 'return-to-review', 'reject', 'forward', 'fetch-outcome'] as $action) {
            $url = 'action="'.route("review-requests.$action", $request).'"';
            in_array($action, $offered, true)
                ? $response->assertSee($url, false)
                : $response->assertDontSee($url, false);
        }
    }

    private function checkedStatuses(TestResponse $response): array
    {
        preg_match_all('/value="(\w+)"\s+checked/', $response->getContent(), $matches);

        return $matches[1];
    }
}
