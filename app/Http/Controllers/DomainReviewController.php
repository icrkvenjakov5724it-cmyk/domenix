<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Services\DomainDeletion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Domains of all customers for operators; access is limited by the role middleware in routes/web.php.
 */
class DomainReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $status = is_string($status) && isset(Domain::STATUS_LABELS[$status]) ? $status : null;

        $domains = Domain::with(['customer', 'domainExtension'])
            ->when($status, fn ($query) => $query->withStatus($status))
            ->orderBy('label')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('reviewDomain.index', ['domains' => $domains, 'selectedStatus' => $status]);
    }

    public function show(Domain $domain): View
    {
        return view('reviewDomain.show', [
            'domain' => $domain->load(['customer', 'domainRoles.contact', 'deletedFromRegistryBy']),
        ]);
    }

    public function recordDeletion(Request $request, Domain $domain, DomainDeletion $deletion): RedirectResponse
    {
        $deletion->record($domain, $request->user());

        return redirect()
            ->route('review-domains.show', $domain)
            ->with('success', "Brisanje domena {$domain->fullName()} je evidentirano.");
    }
}
