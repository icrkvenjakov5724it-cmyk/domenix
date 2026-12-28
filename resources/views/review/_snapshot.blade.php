{{-- Needs $snapshot, $title, $description and $roles (names of the roles it holds); $domainRequest is from the page. --}}
<section class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
    <details>
        <summary class="cursor-pointer text-lg font-medium text-gray-900">{{ $title }}</summary>
        <p class="mt-2 text-sm text-gray-500">{{ $description }}</p>
        <dl class="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-gray-500">Naziv domena</dt>
                <dd class="mt-1 break-words text-gray-900">{{ $snapshot->payload['full_name'] }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Period</dt>
                <dd class="mt-1 text-gray-900">{{ \App\Models\DomainRequest::yearsLabel($snapshot->payload['years']) }}</dd>
            </div>
            @if ($domainRequest->type === 'renewal')
                @foreach ($snapshot->renewalDates($domainRequest->status === 'renewed') as $label => $date)
                    <div>
                        <dt class="text-sm text-gray-500">{{ $label }}</dt>
                        <dd class="mt-1 text-gray-900">{{ $date }}</dd>
                    </div>
                @endforeach
            @endif
        </dl>
        @if ($domainRequest->type === 'registration')
            <h4 class="mt-6 font-medium text-gray-900">Kontakti</h4>
            <x-request-parties class="mt-2" :parties="$snapshot->parties()" :roles="$roles" />
            <h4 class="mt-6 font-medium text-gray-900">DNS serveri</h4>
            <x-request-name-servers class="mt-2" :hostnames="$snapshot->payload['name_servers']" />
        @elseif (isset($snapshot->payload['parties']))
            <h4 class="mt-6 font-medium text-gray-900">Platilac</h4>
            <x-payer class="mt-2" :contact="$snapshot->parties()->sole()" />
        @endif
    </details>
</section>
