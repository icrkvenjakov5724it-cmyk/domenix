{{-- Needs $domainRequest; the operator's page also sets $forOperator. --}}
@php
    $renewal = $domainRequest->renewalSnapshot();
    $details = [
        ...(($forOperator ?? false) ? ['Naručilac' => $domainRequest->customer->name] : []),
        'Naziv domena' => $domainRequest->fullName(),
        'Tip' => $domainRequest->typeLabel(),
        'Period' => \App\Models\DomainRequest::yearsLabel($domainRequest->years),
        ...($renewal?->renewalDates($domainRequest->status === 'renewed') ?? []),
        'Datum podnošenja' => $domainRequest->submitted_at->format('d.m.Y.'),
        'Podnosilac' => $domainRequest->submittedBy->name,
    ];
    $notRenewed = $renewal && in_array($domainRequest->status, ['rejected', 'failed'], true);
    [$reasonTitle, $reason] = match ($domainRequest->status) {
        'rejected' => ['Obrazloženje odbijanja', $domainRequest->rejection_reason],
        'failed' => ['Razlog neuspeha', $domainRequest->failure_reason],
        default => [null, null],
    };
    $cardClass = 'p-4 sm:p-8 bg-white shadow sm:rounded-lg';
@endphp

@if ($reason)
    <section class="border-l-4 border-red-500 bg-red-50 p-4 text-red-800 sm:px-8">
        <h3 class="font-medium">{{ $reasonTitle }}</h3>
        <p class="mt-1 whitespace-pre-line break-words">{{ $reason }}</p>
    </section>
@endif

<section class="{{ $cardClass }}">
    <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($details as $label => $value)
            <div>
                <dt class="text-sm text-gray-500">{{ $label }}</dt>
                <dd class="mt-1 break-words text-gray-900">{{ $value }}</dd>
                @if ($notRenewed && $label === 'Traženi novi istek')
                    <dd class="mt-1 text-sm text-gray-600">Domen nije produžen; istek je ostao {{ $details['Postojeći istek'] }}</dd>
                @endif
            </div>
        @endforeach
    </dl>
</section>

@if ($renewal)
    <section class="{{ $cardClass }}">
        <h3 class="text-lg font-medium text-gray-900">Platilac</h3>
        <x-payer class="mt-4" :contact="$renewal->parties()->sole()" />
    </section>
@endif

{{-- A renewal does not change the contacts or the name servers. --}}
@if ($domainRequest->type === 'registration')
    <section class="{{ $cardClass }}">
        <h3 class="text-lg font-medium text-gray-900">Kontakti</h3>
        <x-request-parties class="mt-4" :parties="$domainRequest->requestParties" />
    </section>

    <section class="{{ $cardClass }}">
        <h3 class="text-lg font-medium text-gray-900">DNS serveri</h3>
        <x-request-name-servers class="mt-4" :hostnames="$domainRequest->requestNameServers->pluck('hostname')->all()" />
    </section>
@endif
