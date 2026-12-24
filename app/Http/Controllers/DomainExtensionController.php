<?php

namespace App\Http\Controllers;

use App\Http\Requests\DomainExtensionStoreRequest;
use App\Http\Requests\DomainExtensionUpdateRequest;
use App\Models\DomainExtension;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DomainExtensionController extends Controller
{
    public function index(Request $request): Response
    {
        $domainExtensions = DomainExtension::all();

        return view('domainExtension.index', [
            'domainExtensions' => $domainExtensions,
        ]);
    }

    public function create(Request $request): Response
    {
        return view('domainExtension.create');
    }

    public function store(DomainExtensionStoreRequest $request): Response
    {
        $domainExtension = DomainExtension::create($request->validated());

        $request->session()->flash('domainExtension.id', $domainExtension->id);

        return redirect()->route('domainExtensions.index');
    }

    public function show(Request $request, DomainExtension $domainExtension): Response
    {
        return view('domainExtension.show', [
            'domainExtension' => $domainExtension,
        ]);
    }

    public function edit(Request $request, DomainExtension $domainExtension): Response
    {
        return view('domainExtension.edit', [
            'domainExtension' => $domainExtension,
        ]);
    }

    public function update(DomainExtensionUpdateRequest $request, DomainExtension $domainExtension): Response
    {
        $domainExtension->update($request->validated());

        $request->session()->flash('domainExtension.id', $domainExtension->id);

        return redirect()->route('domainExtensions.index');
    }

    public function destroy(Request $request, DomainExtension $domainExtension): Response
    {
        $domainExtension->delete();

        return redirect()->route('domainExtensions.index');
    }
}
