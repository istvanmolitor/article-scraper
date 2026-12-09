<?php

namespace App\Http\Controllers\Scraper;

use App\Http\Controllers\Controller;
use App\Models\Person;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PersonController extends Controller
{
    /**
     * Sortable columns, keyed by the public sort key accepted in the request.
     */
    private const SORTABLE = ['name', 'articles_count', 'created_at'];

    /**
     * Display a searchable, sortable, paginated listing of the people.
     */
    public function index(Request $request): Response
    {
        $sort = $request->string('sort', 'name')->toString();
        $sort = in_array($sort, self::SORTABLE, true) ? $sort : 'name';

        $direction = $request->string('direction', 'asc')->toString();
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        $people = Person::query()
            ->withCount('articles')
            ->when($request->string('search')->toString(), fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy($sort, $direction)
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('people/Index', [
            'people' => $people,
            'filters' => [
                'search' => $request->string('search')->toString() ?: null,
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    /**
     * Display the given person, with the articles mentioning them in reverse chronological order.
     */
    public function show(Person $person): Response
    {
        $articles = $person->articles()
            ->with('link.domain')
            ->orderByDesc('published_at')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('people/Show', [
            'person' => $person,
            'articles' => $articles,
        ]);
    }
}
