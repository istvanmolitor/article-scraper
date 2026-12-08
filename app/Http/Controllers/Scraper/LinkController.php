<?php

namespace App\Http\Controllers\Scraper;

use App\Enums\LinkStatus;
use App\Http\Controllers\Controller;
use App\Models\Link;
use App\Services\Scraper\LinkDownloader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class LinkController extends Controller
{
    /**
     * Display a listing of the links.
     */
    public function index(Request $request): Response
    {
        $links = Link::query()
            ->with('domain')
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->when($request->integer('domain_id'), fn ($query, $domainId) => $query->where('domain_id', $domainId))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('links/Index', [
            'links' => $links,
            'filters' => $request->only(['status', 'domain_id']),
        ]);
    }

    /**
     * Display the given link, along with its lineage.
     */
    public function show(Link $link): Response
    {
        $link->load(['domain', 'parent', 'children']);

        return Inertia::render('links/Show', [
            'link' => $link,
        ]);
    }

    /**
     * Download the given link now: fetch its URL and either extract its child links
     * (robots.txt/sitemap) or save the article HTML, depending on the link type.
     */
    public function download(Link $link, LinkDownloader $downloader): RedirectResponse
    {
        $downloader->process($link, maxAttempts: 3);

        $message = $link->status === LinkStatus::Failed
            ? __('A link letöltése sikertelen: :error', ['error' => $link->error])
            : __('A link letöltve.');

        Inertia::flash('toast', [
            'type' => $link->status === LinkStatus::Failed ? 'error' : 'success',
            'message' => $message,
        ]);

        return back();
    }

    /**
     * Remove the given link, along with its saved HTML file, if any.
     */
    public function destroy(Link $link): RedirectResponse
    {
        if ($link->html_path !== null) {
            Storage::disk('articles')->delete($link->html_path);
        }

        $link->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('A link törölve.')]);

        return to_route('links.index');
    }
}
