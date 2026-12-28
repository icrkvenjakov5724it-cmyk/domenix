<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRenewalRequest;
use App\Models\Domain;
use App\Models\DomainRequest;
use App\Services\RenewalCalculator;
use App\Services\RenewalSubmitter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class RenewalController extends Controller implements HasMiddleware
{
    /**
     * Apply DomainPolicy before form request validation runs.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:renew,domain'),
        ];
    }

    public function create(Request $request, Domain $domain, RenewalCalculator $calculator): View|RedirectResponse
    {
        if ($calculator->problemWithDomain($domain) !== null) {
            // That page shows the reason.
            return redirect()->route('domains.show', $domain);
        }

        $periods = [];

        foreach (range(RenewalCalculator::MIN_YEARS, RenewalCalculator::MAX_YEARS) as $years) {
            $periods[$years] = [
                'label' => DomainRequest::yearsLabel($years),
                'expiry' => $calculator->newExpiry($domain->expires_at, $years)->format('d.m.Y.'),
                'problem' => $calculator->problemWithYears($domain->expires_at, $years),
            ];
        }

        $entered = $request->old('years');

        return view('domain.renew', [
            'domain' => $domain,
            'periods' => $periods,
            'selected' => is_scalar($entered) && isset($periods[(string) $entered]) ? (int) $entered : RenewalCalculator::MIN_YEARS,
        ]);
    }

    public function store(StoreRenewalRequest $request, Domain $domain, RenewalSubmitter $submitter): RedirectResponse
    {
        $domainRequest = $submitter->submit($domain, $request->user(), (int) $request->validated('years'));

        return redirect()
            ->route('registration-requests.show', $domainRequest)
            ->with('success', "Zahtev #{$domainRequest->id} za produženje je podnet.");
    }
}
