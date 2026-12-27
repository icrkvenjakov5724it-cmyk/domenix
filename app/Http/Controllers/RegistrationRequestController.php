<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckAvailabilityRequest;
use App\Http\Requests\ContactStoreRequest;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Contact;
use App\Models\DomainExtension;
use App\Models\DomainRequest;
use App\Models\RequestPartyRole;
use App\Rules\NameServerList;
use App\Services\NameAvailability;
use App\Services\RegistrationSubmitter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\MessageBag;
use Illuminate\View\View;

class RegistrationRequestController extends Controller implements HasMiddleware
{
    /**
     * Apply DomainRequestPolicy before form request validation runs.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,'.DomainRequest::class, only: ['index']),
            new Middleware('can:create,'.DomainRequest::class, only: ['create', 'store']),
            new Middleware('can:view,domainRequest', only: ['show']),
        ];
    }

    public function index(Request $request): View
    {
        $domainRequests = DomainRequest::with(['domainExtension', 'domain.domainExtension'])
            ->where('customer_id', $request->user()->customer_id)
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(15);

        return view('registrationRequest.index', ['domainRequests' => $domainRequests]);
    }

    public function checkAvailability(CheckAvailabilityRequest $request, NameAvailability $availability): JsonResponse
    {
        $label = $request->validated('label');
        $extension = DomainExtension::findOrFail($request->validated('domain_extension_id'));
        $fullName = "{$label}.{$extension->name}";
        $problem = $availability->problemWith($label, $extension);

        return response()->json([
            'available' => $problem === null,
            'full_name' => $fullName,
            'message' => $problem ?? "Domen {$fullName} je dostupan za registraciju.",
        ]);
    }

    public function create(Request $request): View
    {
        $contacts = Contact::where('customer_id', $request->user()->customer_id)->orderedByName()->get();

        return view('registrationRequest.create', ['form' => [
            'checkUrl' => route('registration-requests.check-availability'),
            'roles' => RequestPartyRole::ROLE_LABELS,
            'extensions' => DomainExtension::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'contacts' => $contacts->mapWithKeys(fn (Contact $contact) => [
                "c{$contact->id}" => ['name' => $contact->displayName(), 'email' => $contact->email],
            ])->all(),
            'contactMessages' => (new ContactStoreRequest)->browserMessages(),
            'nameServerRule' => [
                'host' => NameServerList::HOST_PATTERN,
                'ip' => NameServerList::IP_PATTERN,
                'messages' => NameServerList::MESSAGES,
            ],
            ...$this->enteredData($request),
        ]]);
    }

    /**
     * What the user entered before the form was rejected, or an empty form.
     *
     * @return array<string, mixed>
     */
    private function enteredData(Request $request): array
    {
        $errors = $request->session()->get('errors')?->getBag('default') ?? new MessageBag;
        $nameErrors = [...$errors->get('label'), ...$errors->get('domain_extension_id')];
        $wasSubmitted = $request->old('label') !== null;
        $text = fn (mixed $value) => is_scalar($value) ? (string) $value : '';

        $nameServers = $request->old('name_servers');
        $nameServers = array_map($text, is_array($nameServers) ? array_values($nameServers) : []);
        $parties = $request->old('parties');

        return [
            // The first step with an error.
            'step' => match (true) {
                $nameErrors !== [] || $errors->has('years') => 1,
                $errors->has('parties') || $errors->has('parties.*') => 2,
                $errors->has('name_servers') => 3,
                default => 1,
            },
            'errors' => $errors->getMessages(),
            'label' => $text($request->old('label')),
            'extensionId' => $text($request->old('domain_extension_id')),
            'years' => $text($request->old('years', 1)),
            // A name without errors was checked before the form was sent, and is checked again when it is saved.
            'check' => $nameErrors !== [] || $wasSubmitted
                ? ['available' => $nameErrors === [], 'message' => implode("\n", $nameErrors)]
                : null,
            'parties' => array_filter(is_array($parties) ? $parties : [], is_array(...)),
            'nameServers' => array_slice(array_pad($nameServers, 4, ''), 0, 4),
            'noNameServers' => $wasSubmitted && implode('', $nameServers) === '',
        ];
    }

    public function store(StoreRegistrationRequest $request, RegistrationSubmitter $submitter): RedirectResponse
    {
        $domainRequest = $submitter->submit($request->user(), $request->validated());

        return redirect()
            ->route('registration-requests.show', $domainRequest)
            ->with('success', "Zahtev #{$domainRequest->id} je podnet.");
    }

    public function show(DomainRequest $domainRequest): View
    {
        $domainRequest->load([
            'submittedBy',
            'requestParties' => fn ($query) => $query->orderBy('id'),
            'requestParties.requestPartyRoles',
            'requestNameServers' => fn ($query) => $query->orderBy('position'),
            'processingLogs' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
            'processingLogs.user',
        ]);

        return view('registrationRequest.show', ['domainRequest' => $domainRequest]);
    }
}
