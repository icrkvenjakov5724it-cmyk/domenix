<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactStoreRequest;
use App\Http\Requests\ContactUpdateRequest;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class ContactController extends Controller implements HasMiddleware
{
    /**
     * Apply ContactPolicy before form request validation runs.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,'.Contact::class, only: ['index']),
            new Middleware('can:create,'.Contact::class, only: ['create', 'store']),
            new Middleware('can:view,contact', only: ['show']),
            new Middleware('can:update,contact', only: ['edit', 'update']),
            new Middleware('can:delete,contact', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        // Only operators may choose whose contacts to list.
        $customerId = $user->isOperator() ? $request->integer('customer_id') : $user->customer_id;

        $contacts = Contact::with('customer')
            ->when(
                ! $user->isOperator() || $customerId,
                fn ($query) => $query->where('customer_id', $customerId),
            )
            ->orderByRaw("CASE WHEN type = 'company' THEN COALESCE(company_name, first_name) ELSE first_name END")
            ->orderBy('last_name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('contact.index', [
            'contacts' => $contacts,
            'customers' => $this->customersFor($user),
            'selectedCustomerId' => $customerId,
        ]);
    }

    public function create(Request $request): View
    {
        return view('contact.create', [
            'customers' => $this->customersFor($request->user()),
        ]);
    }

    public function store(ContactStoreRequest $request): RedirectResponse
    {
        $contact = Contact::create([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ]);

        $request->session()->flash('contact.id', $contact->id);

        return redirect()->route('contacts.index')->with('success', 'Kontakt je sačuvan.');
    }

    public function show(Request $request, Contact $contact): View
    {
        return view('contact.show', [
            'contact' => $contact,
            'requestsCount' => $contact->requestParties()->distinct()->count('domain_request_id'),
            'domainsCount' => $contact->domainRoles()->distinct()->count('domain_id'),
        ]);
    }

    public function edit(Request $request, Contact $contact): View
    {
        return view('contact.edit', [
            'contact' => $contact,
            'customers' => $this->customersFor($request->user()),
        ]);
    }

    public function update(ContactUpdateRequest $request, Contact $contact): RedirectResponse
    {
        $contact->update([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ]);

        $request->session()->flash('contact.id', $contact->id);

        return redirect()->route('contacts.index')->with('success', 'Kontakt je sačuvan.');
    }

    public function destroy(Request $request, Contact $contact): RedirectResponse
    {
        if ($contact->isInUse()) {
            return back()->withErrors([
                'contact' => 'Kontakt je korišćen u zahtevu ili na domenu i ne može da se obriše.',
            ]);
        }

        $contact->delete();

        return redirect()->route('contacts.index')->with('success', 'Kontakt je obrisan.');
    }

    /**
     * Customers offered in the views; null for clients, who only work with their own.
     *
     * @return Collection<int, Customer>|null
     */
    private function customersFor(User $user): ?Collection
    {
        return $user->isOperator() ? Customer::orderBy('name')->get() : null;
    }
}
