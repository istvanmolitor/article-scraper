<?php

namespace App\Http\Controllers\Scraper;

use App\Http\Controllers\Controller;
use App\Http\Requests\Scraper\DomainStoreRequest;
use App\Http\Requests\Scraper\DomainUpdateRequest;
use App\Models\Domain;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DomainController extends Controller
{
    /**
     * Display a listing of the domains.
     */
    public function index(): Response
    {
        return Inertia::render('domains/Index', [
            'domains' => Domain::query()->latest()->paginate(20),
        ]);
    }

    /**
     * Show the form for creating a new domain.
     */
    public function create(): Response
    {
        return Inertia::render('domains/Create');
    }

    /**
     * Store a newly created domain.
     */
    public function store(DomainStoreRequest $request): RedirectResponse
    {
        Domain::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('A domain létrehozva.')]);

        return to_route('domains.index');
    }

    /**
     * Show the form for editing the given domain.
     */
    public function edit(Domain $domain): Response
    {
        return Inertia::render('domains/Edit', [
            'domain' => $domain,
        ]);
    }

    /**
     * Update the given domain.
     */
    public function update(DomainUpdateRequest $request, Domain $domain): RedirectResponse
    {
        $domain->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('A domain frissítve.')]);

        return to_route('domains.index');
    }

    /**
     * Remove the given domain.
     */
    public function destroy(Domain $domain): RedirectResponse
    {
        $domain->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('A domain törölve.')]);

        return to_route('domains.index');
    }
}
