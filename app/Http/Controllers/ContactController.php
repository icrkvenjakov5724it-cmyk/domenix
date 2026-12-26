<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactStoreRequest;
use App\Http\Requests\ContactUpdateRequest;
use App\Models\Contact;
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

        $contacts = Contact::query()
            ->unless($user->isOperator(), fn ($query) => $query->where('customer_id', $user->customer_id))
            ->get();

        return view('contact.index', [
            'contacts' => $contacts,
        ]);
    }

    public function create(Request $request): View
    {
        return view('contact.create');
    }

    public function store(ContactStoreRequest $request): RedirectResponse
    {
        $contact = Contact::create([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ]);

        $request->session()->flash('contact.id', $contact->id);

        return redirect()->route('contacts.index');
    }

    public function show(Request $request, Contact $contact): View
    {
        return view('contact.show', [
            'contact' => $contact,
        ]);
    }

    public function edit(Request $request, Contact $contact): View
    {
        return view('contact.edit', [
            'contact' => $contact,
        ]);
    }

    public function update(ContactUpdateRequest $request, Contact $contact): RedirectResponse
    {
        $contact->update([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ]);

        $request->session()->flash('contact.id', $contact->id);

        return redirect()->route('contacts.index');
    }

    public function destroy(Request $request, Contact $contact): RedirectResponse
    {
        if ($contact->isInUse()) {
            return back()->withErrors([
                'contact' => 'Kontakt je korišćen u zahtevu ili na domenu i ne može da se obriše.',
            ]);
        }

        $contact->delete();

        return redirect()->route('contacts.index');
    }
}
