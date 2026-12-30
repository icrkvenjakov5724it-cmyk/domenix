<?php

namespace App\Http\Controllers;

use App\Http\Requests\DomainExtensionStoreRequest;
use App\Http\Requests\DomainExtensionUpdateRequest;
use App\Models\DomainExtension;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DomainExtensionController extends Controller
{
    public function index(Request $request): View
    {
        $domainExtensions = DomainExtension::orderBy('name')->paginate(15);

        return view('domainExtension.index', [
            'domainExtensions' => $domainExtensions,
        ]);
    }

    public function count(): JsonResponse
    {
        return response()->json([
            'count' => DomainExtension::where('is_active', true)->count(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('domainExtension.create');
    }

    public function store(DomainExtensionStoreRequest $request): RedirectResponse
    {
        $domainExtension = DomainExtension::create($request->validated());

        $request->session()->flash('domainExtension.id', $domainExtension->id);

        return redirect()->route('domain-extensions.index')->with('success', 'Ekstenzija je sačuvana.');
    }

    public function show(Request $request, DomainExtension $domainExtension): View
    {
        return view('domainExtension.show', [
            'domainExtension' => $domainExtension,
        ]);
    }

    public function edit(Request $request, DomainExtension $domainExtension): View
    {
        return view('domainExtension.edit', [
            'domainExtension' => $domainExtension,
        ]);
    }

    public function update(DomainExtensionUpdateRequest $request, DomainExtension $domainExtension): RedirectResponse
    {
        $domainExtension->update($request->validated());

        $request->session()->flash('domainExtension.id', $domainExtension->id);

        return redirect()->route('domain-extensions.index')->with('success', 'Ekstenzija je sačuvana.');
    }

    public function destroy(Request $request, DomainExtension $domainExtension): RedirectResponse
    {
        if ($domainExtension->isInUse()) {
            return back()->withErrors([
                'extension' => 'Ekstenzija je korišćena u zahtevu ili na domenu i ne može da se obriše. Možete je deaktivirati.',
            ]);
        }

        $domainExtension->delete();

        return redirect()->route('domain-extensions.index')->with('success', 'Ekstenzija je obrisana.');
    }
}
