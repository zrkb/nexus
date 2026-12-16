<?php

namespace Nexus\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Nexus\Search\GlobalSearch;

/**
 * It doesn't extend BaseController: there is no permission for the search
 * itself. Each admin finds only what they can see.
 */
class SearchController extends Controller
{
    /**
     * Get the results of the search bar, which asks while the admin writes.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Nexus\Search\GlobalSearch  $globalSearch
     * @return \Illuminate\Contracts\View\View
     */
    public function index(Request $request, GlobalSearch $globalSearch)
    {
        $validated = $request->validate(['q' => 'required|string|max:100']);

        return view('nexus::search/results', ['groups' => $globalSearch->find($validated['q'])]);
    }
}
