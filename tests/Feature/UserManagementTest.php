<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Customer;
use App\Models\Domain;
use App\Models\DomainRequest;
use App\Models\ProcessingLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private const LAST_ADMIN = 'Ovo je poslednji aktivni administrator. Bar jedan mora da ostane.';

    private const HAS_HISTORY = 'Nalog ima istoriju i ne može da se obriše. Deaktivirajte ga.';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Ana Admin']);
        $this->actingAs($this->admin);
    }

    public function test_admin_creates_a_client_who_can_log_in(): void
    {
        $customer = Customer::factory()->create();

        $this->post(route('users.store'), $this->formData(['customer_id' => $customer->id, 'email' => 'Nova@Primer.test']))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'Korisnik je sačuvan.');

        $user = User::where('email', 'nova@primer.test')->sole();
        $this->assertSame(['client', $customer->id, true], [$user->role, $user->customer_id, $user->is_active]);

        $this->post(route('logout'));
        $this->assertGuest();
        $this->post(route('login'), ['email' => 'nova@primer.test', 'password' => 'tajna-lozinka'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->get(route('registration-requests.create'))->assertOk();
    }

    public function test_customer_is_not_saved_for_other_roles(): void
    {
        $customer = Customer::factory()->create();
        $this->post(route('users.store'), $this->formData(['role' => 'operator', 'customer_id' => $customer->id]))
            ->assertSessionHasNoErrors();
        $this->assertNull(User::where('email', 'nova@primer.test')->sole()->customer_id);

        $client = User::factory()->create();
        $this->put(route('users.update', $client), $this->dataOf($client, ['role' => 'operator']))->assertSessionHasNoErrors();
        $this->assertSame(['operator', null], [$client->fresh()->role, $client->fresh()->customer_id]);
    }

    #[TestWith(['name', '', 'Unesite ime i prezime.'])]
    #[TestWith(['email', 'nije-adresa', 'Unesite ispravnu e-mail adresu.'])]
    #[TestWith(['email', 'ZAUZETA@primer.test', 'Nalog sa tom e-mail adresom već postoji.'])]
    #[TestWith(['role', 'x', 'Izaberite ulogu.'])]
    #[TestWith(['customer_id', '', 'Izaberite naručioca.'])]
    #[TestWith(['customer_id', '999999', 'Izaberite naručioca.'])]
    #[TestWith(['password', '', 'Unesite lozinku.'])]
    #[TestWith(['password', 'kratka1', 'Lozinka mora da ima najmanje 8 znakova.'])]
    #[TestWith(['password', 'druga-lozinka', 'Lozinka i potvrda lozinke se ne poklapaju.'])]
    public function test_invalid_data_is_rejected(string $field, string $value, string $message): void
    {
        User::factory()->create(['email' => 'zauzeta@primer.test']);
        $count = User::count();
        $data = $this->formData(['customer_id' => Customer::factory()->create()->id]);

        $this->from(route('users.create'))->post(route('users.store'), [...$data, $field => $value])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertSame($count, User::count());
        $this->get(route('users.create'))->assertSee($message);
    }

    public function test_password_is_changed_only_when_entered(): void
    {
        $user = User::factory()->create();
        $old = $user->password;

        $this->put(route('users.update', $user), $this->dataOf($user, ['name' => 'Novo Ime']))->assertSessionHasNoErrors();
        $this->assertSame(['Novo Ime', $old], [$user->fresh()->name, $user->fresh()->password]);

        $this->put(route('users.update', $user), $this->dataOf($user, ['password_confirmation' => 'nova-lozinka']))
            ->assertSessionHasErrors(['password' => 'Unesite lozinku.']);

        $this->put(route('users.update', $user), $this->dataOf($user, ['password' => 'nova-lozinka', 'password_confirmation' => 'nova-lozinka']))
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nova-lozinka', $user->fresh()->password));
    }

    public function test_marija_cannot_be_deleted_but_an_account_without_history_can(): void
    {
        $this->seed();
        $marija = User::where('email', 'marija.petrovic@alfapro.test')->sole();
        $new = User::factory()->create();
        $new->createToken('test');

        $this->from(route('users.index'))->delete(route('users.destroy', $marija))
            ->assertRedirect(route('users.index'))
            ->assertSessionHasErrors(['user' => self::HAS_HISTORY]);
        $this->assertModelExists($marija);
        $this->get(route('users.index'))->assertSee(self::HAS_HISTORY);

        $this->delete(route('users.destroy', $new))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'Korisnik je obrisan.');
        $this->assertModelMissing($new);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    #[TestWith([DomainRequest::class, 'submitted_by'])]
    #[TestWith([ProcessingLog::class, 'user_id'])]
    #[TestWith([Contact::class, 'updated_by'])]
    #[TestWith([Domain::class, 'deleted_from_registry_by'])]
    public function test_every_kind_of_history_prevents_deleting(string $model, string $column): void
    {
        $user = User::factory()->operator()->create();
        $model::factory()->create([$column => $user->id]);

        $this->delete(route('users.destroy', $user))->assertSessionHasErrors(['user' => self::HAS_HISTORY]);

        $this->assertModelExists($user);
    }

    public function test_admin_may_not_lock_themselves_out(): void
    {
        User::factory()->admin()->create();
        $url = route('users.update', $this->admin);

        $this->put($url, $this->dataOf($this->admin, ['is_active' => '0']))
            ->assertSessionHasErrors(['is_active' => 'Ne možete da deaktivirate sopstveni nalog.']);
        $this->put($url, $this->dataOf($this->admin, ['role' => 'operator']))
            ->assertSessionHasErrors(['role' => 'Ne možete da promenite sopstvenu ulogu.']);
        $this->delete(route('users.destroy', $this->admin))
            ->assertSessionHasErrors(['user' => 'Ne možete da obrišete sopstveni nalog.']);

        $this->assertSame(['admin', true], [$this->admin->fresh()->role, $this->admin->fresh()->is_active]);

        $this->put($url, $this->dataOf($this->admin, ['name' => 'Novo Ime']))->assertSessionHasNoErrors();
        $this->assertSame('Novo Ime', $this->admin->fresh()->name);
    }

    public function test_last_active_admin_is_kept(): void
    {
        // Another administrator has just deactivated this one, whose request is already being processed.
        $last = User::factory()->admin()->create();
        User::whereKey($this->admin->id)->update(['is_active' => false]);

        $this->put(route('users.update', $last), $this->dataOf($last, ['is_active' => '0']))
            ->assertSessionHasErrors(['is_active' => self::LAST_ADMIN]);
        $this->put(route('users.update', $last), $this->dataOf($last, ['role' => 'operator']))
            ->assertSessionHasErrors(['role' => self::LAST_ADMIN]);
        $this->delete(route('users.destroy', $last))
            ->assertSessionHasErrors(['user' => self::LAST_ADMIN]);

        $this->assertSame(['admin', true], [$last->fresh()->role, $last->fresh()->is_active]);
    }

    public function test_another_admin_may_be_changed_while_one_remains(): void
    {
        $other = User::factory()->admin()->create();

        $this->put(route('users.update', $other), $this->dataOf($other, ['is_active' => '0']))->assertSessionHasNoErrors();
        $this->assertFalse($other->fresh()->is_active);

        $this->delete(route('users.destroy', $other))->assertSessionHasNoErrors();
        $this->assertModelMissing($other);
    }

    public function test_list_shows_accounts_and_is_filtered_by_role(): void
    {
        $this->seed();

        $this->get(route('users.index'))->assertOk()->assertSeeInOrder([
            'Marija Petrović', 'marija.petrovic@alfapro.test', 'Klijent', 'Alfapro IT d.o.o.', 'Aktivan',
            'Milica Marković', 'Operater', '—', 'Aktivan',
            'Petar Ilić', 'Operater', 'Neaktivan',
        ]);

        $operators = $this->get(route('users.index', ['role' => 'operator']))
            ->assertSee('<option value="operator" selected>Operater</option>', false)
            ->viewData('users');
        $this->assertSame(['Milica Marković', 'Petar Ilić'], $operators->pluck('name')->all());

        $this->assertCount(6, $this->get(route('users.index', ['role' => 'x']))->viewData('users'));
        $this->assertCount(6, $this->get(route('users.index', ['role' => ['client']]))->assertOk()->viewData('users'));
    }

    public function test_list_is_paginated_and_keeps_the_filter(): void
    {
        User::factory()->operator()->count(16)->create();

        $first = $this->get(route('users.index', ['role' => 'operator']))->viewData('users');
        $this->assertCount(15, $first);
        $this->assertCount(1, $this->get($first->nextPageUrl())->viewData('users'));
    }

    public function test_forms_and_details_show_the_account(): void
    {
        $user = User::factory()->create();

        $this->get(route('users.create'))->assertOk()->assertSee(['Novi korisnik', 'Izaberite ulogu']);
        $this->get(route('users.show', $user))->assertOk()->assertSee([$user->email, $user->customer->name, 'Aktivan']);
        $this->get(route('users.edit', $user))->assertOk()
            ->assertSee('<option value="client" selected>Klijent</option>', false)
            ->assertSee('<option value="'.$user->customer_id.'" selected>', false)
            ->assertDontSee($user->password);
    }

    #[TestWith(['operator'])]
    #[TestWith(['client'])]
    public function test_other_roles_have_no_access(string $role): void
    {
        $user = User::factory()->create();
        $this->actingAs(User::factory()->create(['role' => $role]));
        $count = User::count();

        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
        $this->get(route('users.show', $user))->assertForbidden();
        $this->get(route('users.edit', $user))->assertForbidden();
        $this->post(route('users.store'), $this->formData(['role' => 'admin']))->assertForbidden();
        $this->put(route('users.update', $user), $this->dataOf($user, ['role' => 'admin']))->assertForbidden();
        $this->delete(route('users.destroy', $user))->assertForbidden();

        $this->assertSame($count, User::count());
        $this->assertSame('client', $user->fresh()->role);
    }

    /**
     * What the form for a new client sends, still without a customer.
     */
    private function formData(array $changes = []): array
    {
        return [
            'name' => 'Nova Korisnica',
            'email' => 'nova@primer.test',
            'role' => 'client',
            'customer_id' => '',
            'is_active' => '1',
            'password' => 'tajna-lozinka',
            'password_confirmation' => 'tajna-lozinka',
            ...$changes,
        ];
    }

    /**
     * What the edit form sends when only the given fields are changed.
     */
    private function dataOf(User $user, array $changes): array
    {
        return [
            ...$user->only('name', 'email', 'role', 'customer_id'),
            'is_active' => $user->is_active ? '1' : '0',
            'password' => '',
            'password_confirmation' => '',
            ...$changes,
        ];
    }
}
