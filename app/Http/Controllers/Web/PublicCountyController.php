<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\County;
use App\Services\SeoService;
use App\Services\Web\PublicCountyService;
use Illuminate\View\View;

class PublicCountyController extends Controller
{
    public function __construct(
        private PublicCountyService $counties,
        private SeoService $seo,
    ) {}

    public const DIRECTORY_HEADING = 'Kenya Counties for 2027 General Elections';

    /**
     * The visible <h1> and the browser title say the same thing, so the page
     * ranks for the words a voter searches with.
     */
    public function index(): View
    {
        $title = self::DIRECTORY_HEADING.' | My Leader Kenya';
        $description = 'All 47 Kenya counties for the 2027 General Elections: see the Governor, Senator, Women Rep, MP and MCA aspirants running in each county on My Leader Kenya.';

        $this->seo->setManagedTitle($title)
            ->setDescription($description)
            ->setCanonical(route('counties.public'))
            ->setOg(['title' => $title, 'description' => $description]);

        return view('counties.public.index', $this->counties->directoryData() + ['heading' => self::DIRECTORY_HEADING]);
    }

    public function show(County $county): View
    {
        $heading = $county->electionHeading();
        $title = $heading.' | My Leader Kenya';
        $label = $county->countyLabel();
        $description = "Meet the {$label} aspirants for the 2027 General Elections: Governor, Senator, Women Rep, MP and MCA candidates, with their profiles, news, events and pages on My Leader Kenya.";

        $this->seo->setManagedTitle($title)
            ->setDescription($description)
            ->setCanonical(route('county.show', $county))
            ->setOg(['title' => $title, 'description' => $description]);

        return view('counties.public.show', $this->counties->dataFor($county) + ['heading' => $heading]);
    }
}
