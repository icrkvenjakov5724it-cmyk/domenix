<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Services\RenewalCalculator;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class DomainController extends Controller implements HasMiddleware
{
    /**
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,'.Domain::class, only: ['index']),
            new Middleware('can:view,domain', only: ['show']),
        ];
    }

    public function index(Request $request): View
    {
        $domains = Domain::with('domainExtension')
            ->where('customer_id', $request->user()->customer_id)
            ->orderBy('label')
            ->orderBy('id')
            ->paginate(15);

        return view('domain.index', ['domains' => $domains]);
    }

    public function show(Domain $domain, RenewalCalculator $calculator): View
    {
        return view('domain.show', [
            'domain' => $domain->load('domainRoles.contact'),
            'renewalProblem' => $calculator->problemWithDomain($domain),
        ]);
    }
}
