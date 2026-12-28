<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserStoreRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Models\Customer;
use App\Models\User;
use App\Services\UserAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserAccounts $accounts) {}

    public function index(Request $request): View
    {
        $role = $request->query('role');
        $role = is_string($role) && isset(User::ROLE_LABELS[$role]) ? $role : null;

        $users = User::with('customer')
            ->when($role, fn ($query) => $query->where('role', $role))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('user.index', [
            'users' => $users,
            'selectedRole' => $role,
        ]);
    }

    public function create(): View
    {
        return view('user.create', ['customers' => Customer::orderBy('name')->get()]);
    }

    public function store(UserStoreRequest $request): RedirectResponse
    {
        User::create($request->validated());

        return redirect()->route('users.index')->with('success', 'Korisnik je sačuvan.');
    }

    public function show(User $user): View
    {
        return view('user.show', ['user' => $user]);
    }

    public function edit(User $user): View
    {
        return view('user.edit', [
            'user' => $user,
            'customers' => Customer::orderBy('name')->get(),
        ]);
    }

    public function update(UserUpdateRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (($data['password'] ?? null) === null) {
            $data = Arr::except($data, 'password');
        }

        $this->accounts->update($user, $request->user(), $data);

        return redirect()->route('users.index')->with('success', 'Korisnik je sačuvan.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->accounts->delete($user, $request->user());

        return redirect()->route('users.index')->with('success', 'Korisnik je obrisan.');
    }
}
