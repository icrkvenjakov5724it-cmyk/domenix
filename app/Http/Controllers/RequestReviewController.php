<?php

namespace App\Http\Controllers;

use App\Http\Requests\CorrectRequestRequest;
use App\Http\Requests\RejectRequestRequest;
use App\Models\DomainRequest;
use App\Models\User;
use App\Services\RegistrationProcessor;
use App\Services\RenewalProcessor;
use App\Services\RequestCorrector;
use App\Services\RequestTransitioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * The operator's review of requests; access is limited by the role middleware in routes/web.php.
 */
class RequestReviewController extends Controller
{
    /**
     * Statuses shown when the operator has not chosen any: requests that wait for the operator.
     */
    private const DEFAULT_STATUSES = ['submitted', 'ready', 'forwarded'];

    public function __construct(
        private readonly RequestTransitioner $transitioner,
        private readonly RequestCorrector $corrector,
        private readonly RegistrationProcessor $registrations,
        private readonly RenewalProcessor $renewals,
    ) {}

    public function index(Request $request): View
    {
        $chosen = Arr::wrap($request->query('status'));
        $statuses = array_values(array_filter(
            array_keys(DomainRequest::STATUS_LABELS),
            fn (string $status) => in_array($status, $chosen, true),
        )) ?: self::DEFAULT_STATUSES;

        $domainRequests = DomainRequest::with(['customer', 'domainExtension', 'domain.domainExtension'])
            ->whereIn('status', $statuses)
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('review.index', ['domainRequests' => $domainRequests, 'statuses' => $statuses]);
    }

    public function show(DomainRequest $domainRequest): View
    {
        return view('review.show', [
            'domainRequest' => $domainRequest->loadDetails()->load('customer'),
            'snapshots' => $domainRequest->requestSnapshots()->get()->keyBy('kind'),
        ]);
    }

    public function edit(DomainRequest $domainRequest): View
    {
        $this->corrector->ensureAllowed($domainRequest);

        return view('review.edit', ['domainRequest' => $domainRequest->loadDetails()]);
    }

    public function update(CorrectRequestRequest $request, DomainRequest $domainRequest): RedirectResponse
    {
        $corrected = $this->corrector->correct($domainRequest, $request->user(), $request->validated());

        return redirect()
            ->route('review-requests.show', $domainRequest)
            ->with('success', $corrected ? 'Podaci su ispravljeni.' : 'Nema izmena.');
    }

    public function markReady(Request $request, DomainRequest $domainRequest): RedirectResponse
    {
        $this->transitioner->transition($domainRequest, $request->user(), 'ready', 'ready');

        return $this->backToRequest($domainRequest, 'je označen kao spreman za prosleđivanje');
    }

    public function returnToReview(Request $request, DomainRequest $domainRequest): RedirectResponse
    {
        $this->transitioner->transition($domainRequest, $request->user(), 'submitted', 'returned');

        return $this->backToRequest($domainRequest, 'je vraćen na pregled');
    }

    public function reject(RejectRequestRequest $request, DomainRequest $domainRequest): RedirectResponse
    {
        $reason = $request->validated('rejection_reason');

        $this->transitioner->transition(
            $domainRequest,
            $request->user(),
            'rejected',
            'rejected',
            ['rejection_reason' => $reason],
            $reason,
        );

        return $this->backToRequest($domainRequest, 'je odbijen');
    }

    public function forward(Request $request, DomainRequest $domainRequest): RedirectResponse
    {
        $processor = $domainRequest->type === 'renewal' ? $this->renewals : $this->registrations;
        $processor->forward($domainRequest, $request->user());

        return $this->backToRequest($domainRequest, 'je prosleđen registru');
    }

    public function fetchOutcome(Request $request, DomainRequest $domainRequest): RedirectResponse
    {
        [$succeeded, $message] = $domainRequest->type === 'renewal'
            ? $this->renewalOutcome($domainRequest, $request->user())
            : $this->registrationOutcome($domainRequest, $request->user());

        $redirect = redirect()->route('review-requests.show', $domainRequest);

        // The page shows the reason of a failure.
        return $succeeded
            ? $redirect->with('success', $message)
            : $redirect->withErrors(['request' => $message]);
    }

    /**
     * @return array{bool, string}
     */
    private function registrationOutcome(DomainRequest $domainRequest, User $operator): array
    {
        $registered = $this->registrations->fetchOutcome($domainRequest, $operator)->registered;
        $name = $domainRequest->fullName();

        return [$registered, $registered ? "Domen {$name} je registrovan." : "Registracija domena {$name} nije uspela."];
    }

    /**
     * @return array{bool, string}
     */
    private function renewalOutcome(DomainRequest $domainRequest, User $operator): array
    {
        $renewed = $this->renewals->fetchOutcome($domainRequest, $operator)->renewed;
        $domain = $domainRequest->domain()->sole();

        return [$renewed, $renewed
            ? "Domen {$domain->fullName()} je produžen do {$domain->expires_at->format('d.m.Y.')}"
            : "Produženje domena {$domain->fullName()} nije uspelo."];
    }

    private function backToRequest(DomainRequest $domainRequest, string $outcome): RedirectResponse
    {
        return redirect()
            ->route('review-requests.show', $domainRequest)
            ->with('success', "Zahtev #{$domainRequest->id} {$outcome}.");
    }
}
