<?php

namespace Tests\Feature;

use App\Models\DomainExtension;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainExtensionViewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->operator()->create());
    }

    public function test_operator_sees_seeded_extensions_ordered_by_name_with_their_status(): void
    {
        $this->seed();

        $this->get(route('domain-extensions.index'))
            ->assertOk()
            ->assertSeeInOrder(['.co.rs', 'Aktivna', '.info', 'Neaktivna', '.net', 'Aktivna', '.rs', 'Aktivna']);
    }

    public function test_unchecking_the_checkbox_saves_inactive_extension(): void
    {
        $extension = DomainExtension::factory()->create(['name' => 'rs', 'is_active' => true]);

        // The hidden field precedes the checkbox, so a checked box overrides it.
        $this->get(route('domain-extensions.edit', $extension))
            ->assertSeeInOrder(['type="hidden" name="is_active" value="0"', 'type="checkbox"', 'value="1"', 'checked'], false);

        // An unchecked box is not submitted; only the hidden "0" is.
        $this->followingRedirects()
            ->put(route('domain-extensions.update', $extension), ['name' => 'rs', 'is_active' => '0'])
            ->assertSee('Ekstenzija je sačuvana.')
            ->assertSee('Neaktivna');

        $this->assertFalse($extension->refresh()->is_active);
    }

    public function test_unchecked_checkbox_stays_unchecked_after_validation_error(): void
    {
        $response = $this->from(route('domain-extensions.create'))
            ->followingRedirects()
            ->post(route('domain-extensions.store'), ['name' => '', 'is_active' => '0'])
            ->assertSee('Unesite naziv ekstenzije.');

        $this->assertDoesNotMatchRegularExpression('/<input[^>]*type="checkbox"[^>]*\schecked/', $response->getContent());
    }

    public function test_operator_sees_message_after_trying_to_delete_extension_in_use(): void
    {
        $this->seed();
        $extension = DomainExtension::where('name', 'rs')->sole();

        $this->from(route('domain-extensions.index'))
            ->followingRedirects()
            ->delete(route('domain-extensions.destroy', $extension))
            ->assertOk()
            ->assertSee('Ekstenzija je korišćena u zahtevu ili na domenu i ne može da se obriše. Možete je deaktivirati.');

        $this->assertModelExists($extension);
    }

    public function test_create_and_delete_show_success_messages(): void
    {
        $this->followingRedirects()
            ->post(route('domain-extensions.store'), ['name' => 'edu.rs', 'is_active' => '1'])
            ->assertSee('Ekstenzija je sačuvana.')
            ->assertSee('.edu.rs');

        $this->followingRedirects()
            ->delete(route('domain-extensions.destroy', DomainExtension::sole()))
            ->assertSee('Ekstenzija je obrisana.')
            ->assertSee('Još nema ekstenzija.');
    }

    public function test_list_is_paginated_by_fifteen(): void
    {
        DomainExtension::factory()->count(16)->sequence(fn ($sequence) => ['name' => "ext{$sequence->index}"])->create();

        $response = $this->get(route('domain-extensions.index'))->assertSee('Prikazano 1–15 od 16');

        $this->assertCount(15, $response->viewData('domainExtensions'));
    }

    public function test_create_and_show_pages_are_displayed(): void
    {
        $extension = DomainExtension::factory()->create(['name' => 'rs', 'description' => null, 'is_active' => false]);

        $this->get(route('domain-extensions.create'))->assertOk()->assertSee('Nova ekstenzija');
        $this->get(route('domain-extensions.show', $extension))->assertOk()->assertSee('.rs')->assertSee('Neaktivna');
    }

    public function test_validation_messages_are_in_serbian(): void
    {
        DomainExtension::factory()->create(['name' => 'com']);
        $extension = DomainExtension::factory()->create(['name' => 'rs']);
        $data = ['name' => 'com', 'description' => str_repeat('a', 256), 'is_active' => 'abc'];
        $errors = [
            'name' => 'Ekstenzija sa tim nazivom već postoji.',
            'description' => 'Opis može da ima najviše 255 znakova.',
            'is_active' => 'Stanje ekstenzije nije ispravno.',
        ];

        $this->post(route('domain-extensions.store'), $data)->assertSessionHasErrors($errors);
        $this->put(route('domain-extensions.update', $extension), $data)->assertSessionHasErrors($errors);
    }
}
