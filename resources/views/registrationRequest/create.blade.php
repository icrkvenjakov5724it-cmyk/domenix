@php
    $selectClass = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    $warningClass = 'rounded-md border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-800';
    $steps = [1 => 'Naziv', 2 => 'Kontakti', 3 => 'DNS', 4 => 'Pregled'];
    $yearLabels = collect(range(1, 10))->mapWithKeys(fn (int $years) => [
        $years => $years.' '.match (true) {
            $years === 1 => 'godina',
            $years < 5 => 'godine',
            default => 'godina',
        },
    ]);
    // Errors of new contacts are shown next to the contact.
    $partyErrors = collect($errors->getMessages())
        ->filter(fn (array $messages, string $field) => Str::startsWith($field, 'parties') && ! Str::is('parties.*.new.*', $field))
        ->flatten()
        ->unique()
        ->all();
    $noNameServersMessage = 'Domen neće biti funkcionalan dok ne unesete najmanje 2 DNS servera. DNS servere možete naknadno podesiti.';
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Novi zahtev za registraciju
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg" x-data="registrationForm(@js($form))" x-on:pageshow.window="submitting = false">
                <ol class="mb-8 grid grid-cols-4 gap-2 text-sm">
                    @foreach ($steps as $number => $name)
                        <li
                            class="border-t-4 pt-2"
                            x-bind:class="step >= {{ $number }} ? 'border-indigo-600 text-indigo-700' : 'border-gray-200 text-gray-500'"
                            x-bind:aria-current="step === {{ $number }} ? 'step' : null"
                        >
                            <span class="block text-xs">Korak {{ $number }}</span>
                            <span x-bind:class="step === {{ $number }} && 'font-semibold'">{{ $name }}</span>
                        </li>
                    @endforeach
                </ol>

                <form method="POST" action="{{ route('registration-requests.store') }}" autocomplete="off" novalidate x-on:submit="submit($event)">
                    @csrf

                    <template x-for="(input, index) in partyInputs" :key="index">
                        <input type="hidden" x-bind:name="input.name" x-bind:value="input.value">
                    </template>

                    {{-- E1 --}}
                    <section data-step="1" class="space-y-6" x-show="step === 1" @style(['display: none' => $form['step'] !== 1])>
                        <h3 tabindex="-1" class="text-lg font-medium text-gray-900 focus:outline-none">Naziv domena</h3>

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                            <div>
                                <x-input-label for="label" value="Naziv" />
                                <x-text-input id="label" name="label" type="text" class="mt-1 block w-full" :value="$form['label']" x-model="label" autocapitalize="none" spellcheck="false" />
                            </div>

                            <div>
                                <x-input-label for="domain_extension_id" value="Ekstenzija" />
                                <select id="domain_extension_id" name="domain_extension_id" x-model="extensionId" class="{{ $selectClass }}">
                                    <option value="">Izaberite ekstenziju</option>
                                    @foreach ($form['extensions'] as $id => $extension)
                                        <option value="{{ $id }}" @selected($form['extensionId'] === (string) $id)>.{{ $extension }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <x-input-label for="years" value="Period registracije" />
                                <select id="years" name="years" x-model="years" class="{{ $selectClass }}">
                                    @foreach ($yearLabels as $years => $yearLabel)
                                        <option value="{{ $years }}" @selected($form['years'] === (string) $years)>{{ $yearLabel }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('years')" class="mt-2" />
                            </div>
                        </div>

                        <x-secondary-button x-on:click="checkAvailability()" x-bind:disabled="checking">Proveri dostupnost</x-secondary-button>

                        <div role="status">
                            <p x-show="checking" style="display: none" class="text-sm text-gray-500">Provera je u toku…</p>
                            <p
                                x-show="check?.message"
                                x-text="check?.message"
                                style="display: none"
                                class="whitespace-pre-line rounded-md border px-4 py-3 text-sm"
                                x-bind:class="check?.available ? 'border-green-200 bg-green-50 text-green-800' : 'border-yellow-300 bg-yellow-50 text-yellow-800'"
                            ></p>
                        </div>
                    </section>

                    {{-- E2 --}}
                    <section data-step="2" class="space-y-6" x-show="step === 2" @style(['display: none' => $form['step'] !== 2])>
                        <h3 tabindex="-1" class="text-lg font-medium text-gray-900 focus:outline-none">Kontakti</h3>
                        <p class="text-sm text-gray-500">Svaka uloga mora da ima kontakt. Isti kontakt možete da izaberete za više uloga.</p>

                        <x-input-error :messages="$partyErrors" />

                        <p x-show="addedContact" style="display: none" role="status" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                            Kontakt „<span x-text="addedContact"></span>“ je dodat i možete da ga izaberete i za druge uloge. U imenik se upisuje kada podnesete zahtev.
                        </p>

                        @foreach ($form['roles'] as $role => $roleLabel)
                            <div>
                                <x-input-label for="role_{{ $role }}" :value="$roleLabel" />
                                <div class="mt-1 flex flex-col gap-3 sm:flex-row sm:items-center">
                                    <select id="role_{{ $role }}" x-model="roles.{{ $role }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="">Izaberi iz imenika</option>
                                        @foreach ($form['contacts'] as $key => $contact)
                                            <option value="{{ $key }}">{{ $contact['name'] }} ({{ $contact['email'] }})</option>
                                        @endforeach
                                        <template x-for="added in newContacts" :key="added.key">
                                            <option
                                                x-bind:value="added.key"
                                                x-bind:selected="roles.{{ $role }} === added.key"
                                                x-text="`${contact(added.key).name} (${contact(added.key).email}) – novi`"
                                            ></option>
                                        </template>
                                    </select>
                                    <x-secondary-button class="shrink-0" x-on:click="openContact({ role: '{{ $role }}' })" aria-label="Novi kontakt za ulogu {{ $roleLabel }}">+ Novi kontakt</x-secondary-button>
                                </div>
                            </div>
                        @endforeach

                        <div x-show="newContacts.length" style="display: none">
                            <h4 class="text-sm font-medium text-gray-700">Novi kontakti u ovom zahtevu</h4>
                            <ul class="mt-2 divide-y divide-gray-200 border-y border-gray-200 text-sm">
                                <template x-for="added in newContacts" :key="added.key">
                                    <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2">
                                        <span class="min-w-0 break-words text-gray-900" x-text="contact(added.key).name"></span>
                                        <span x-show="hasErrors(added)" class="text-red-600">Podaci nisu ispravni.</span>
                                        <span x-show="! isUsed(added.key)" class="text-gray-500">Nema ulogu, pa neće biti sačuvan.</span>
                                        <span class="ms-auto flex gap-4">
                                            <button type="button" class="text-indigo-600 hover:text-indigo-900" x-on:click="openContact({ key: added.key })">Izmeni</button>
                                            <button type="button" class="text-red-600 hover:text-red-900" x-on:click="removeContact(added.key)">Ukloni</button>
                                        </span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </section>

                    {{-- E3 --}}
                    <section data-step="3" class="space-y-6" x-show="step === 3" @style(['display: none' => $form['step'] !== 3])>
                        <h3 tabindex="-1" class="text-lg font-medium text-gray-900 focus:outline-none">DNS serveri</h3>
                        <p class="text-sm text-gray-500">Unesite od 2 do 4 servera, npr. ns1.primer.rs, ili označite da ih nemate.</p>

                        <div x-show="! nameServersChanged && ! nameServerErrors.some(Boolean)">
                            <x-input-error :messages="$errors->get('name_servers')" />
                        </div>

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            @foreach ($form['nameServers'] as $index => $nameServer)
                                <div>
                                    <x-input-label for="name_server_{{ $index }}" value="DNS server {{ $index + 1 }}" />
                                    <x-text-input
                                        id="name_server_{{ $index }}"
                                        name="name_servers[]"
                                        type="text"
                                        class="mt-1 block w-full disabled:bg-gray-100 disabled:text-gray-400"
                                        :value="$nameServer"
                                        x-model="nameServers[{{ $index }}]"
                                        x-bind:disabled="noNameServers"
                                        x-on:change="visitedNameServers[{{ $index }}] = true"
                                        x-bind:aria-invalid="visitedNameServers[{{ $index }}] && nameServerErrors[{{ $index }}] !== ''"
                                        aria-describedby="name_server_{{ $index }}_error"
                                        autocapitalize="none"
                                        spellcheck="false"
                                    />
                                    <p
                                        id="name_server_{{ $index }}_error"
                                        role="status"
                                        class="mt-2 break-words text-sm text-red-600"
                                        x-text="visitedNameServers[{{ $index }}] ? nameServerErrors[{{ $index }}] : ''"
                                    ></p>
                                </div>
                            @endforeach
                        </div>

                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" x-model="noNameServers" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            Nemam DNS servere
                        </label>

                        <div role="status">
                            <p x-show="noNameServers" style="display: none" class="{{ $warningClass }}">{{ $noNameServersMessage }}</p>
                            <p x-show="enteredNameServers.length === 1" style="display: none" class="{{ $warningClass }}">Morate uneti najmanje 2 servera.</p>
                        </div>
                    </section>

                    {{-- E4 --}}
                    <section data-step="4" class="space-y-6" x-show="step === 4" style="display: none">
                        <h3 tabindex="-1" class="text-lg font-medium text-gray-900 focus:outline-none">Pregled zahteva</h3>

                        <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm text-gray-500">Naziv domena</dt>
                                <dd class="mt-1 break-words text-gray-900" x-text="fullName"></dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Period registracije</dt>
                                <dd class="mt-1 text-gray-900" x-text="@js($yearLabels)[years]"></dd>
                            </div>
                        </dl>

                        <div>
                            <h4 class="text-sm text-gray-500">Kontakti</h4>
                            <div class="mt-2 overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead>
                                        <tr class="text-gray-500">
                                            <th scope="col" class="py-2 pe-4 text-left font-medium">Kontakt</th>
                                            @foreach ($form['roles'] as $roleLabel)
                                                <th scope="col" class="px-2 py-2 text-center font-medium">{{ $roleLabel }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <template x-for="party in parties" :key="party.key">
                                            <tr>
                                                <th scope="row" class="py-2 pe-4 text-left font-normal text-gray-900">
                                                    <span x-text="party.contact.name"></span>
                                                    <span class="block text-gray-500" x-text="party.contact.email"></span>
                                                </th>
                                                @foreach ($form['roles'] as $role => $roleLabel)
                                                    <td class="px-2 py-2 text-center text-indigo-700">
                                                        <span x-show="party.roles.includes('{{ $role }}')" role="img" aria-label="da">✓</span>
                                                    </td>
                                                @endforeach
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-sm text-gray-500">DNS serveri</h4>
                            <ul x-show="enteredNameServers.length" class="mt-2 space-y-1 break-words text-gray-900">
                                <template x-for="(server, index) in enteredNameServers" :key="index">
                                    <li x-text="server"></li>
                                </template>
                            </ul>
                            <p x-show="! enteredNameServers.length" class="mt-2 {{ $warningClass }}">{{ $noNameServersMessage }}</p>
                        </div>
                    </section>

                    <div class="mt-8 flex items-center justify-between">
                        <div>
                            <x-secondary-button x-show="step > 1" style="display: none" x-on:click="step--">Nazad</x-secondary-button>
                        </div>
                        <x-primary-button type="button" x-show="step < 4" x-on:click="next()" x-bind:disabled="! canContinue">Dalje</x-primary-button>
                        <x-primary-button x-show="step === 4" style="display: none" x-bind:disabled="submitting">Podnesi zahtev</x-primary-button>
                    </div>
                </form>

                {{-- E2a --}}
                <dialog x-ref="contactDialog" aria-labelledby="contact_dialog_title" class="w-full max-w-xl rounded-lg p-4 shadow-xl backdrop:bg-gray-500/75 sm:p-8">
                    <h3 id="contact_dialog_title" class="mb-6 text-lg font-medium text-gray-900" x-text="editedKey ? 'Izmena novog kontakta' : 'Novi kontakt'"></h3>

                    <form x-ref="contactForm" novalidate x-on:submit.prevent="saveContact()" x-on:input="delete contactErrors[$event.target.name]">
                        @include('contact._fields', ['contact' => null, 'browserErrors' => 'contactErrors'])

                        <div class="mt-6 flex justify-end gap-4">
                            <x-secondary-button x-on:click="$refs.contactDialog.close()">Odustani</x-secondary-button>
                            <x-primary-button>Sačuvaj kontakt</x-primary-button>
                        </div>
                    </form>
                </dialog>
            </div>
        </div>
    </div>
</x-app-layout>
