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
        </dl>
        @if ($domainRequest->type === 'registration')
            <h4 class="mt-6 font-medium text-gray-900">Kontakti</h4>
            <x-request-parties class="mt-2" :parties="$snapshot->parties()" :roles="$roles" />
            <h4 class="mt-6 font-medium text-gray-900">DNS serveri</h4>
            <x-request-name-servers class="mt-2" :hostnames="$snapshot->payload['name_servers']" />
        @endif
    </details>
</section>
