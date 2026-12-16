<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\PoliticalParty;
use App\Models\Video;
use App\Services\Web\VideoLibraryService;
use App\Services\Web\ViewTracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * Public video library. Every single-filter listing has a readable path:
 * /videos/aspirant/{aspirant}, /videos/party/{party}, /videos/2026 and
 * /videos/2026/12. The filter form submits a query string, which redirects
 * to that path when it can.
 */
class VideoController extends Controller
{
    public function __construct(
        private VideoLibraryService $library,
        private ViewTracker $viewTracker,
    ) {}

    public function index(Request $request): RedirectResponse|View
    {
        $filters = $request->validate([
            'aspirant' => ['nullable', 'string', 'max:200'],
            'party' => ['nullable', 'string', 'max:200'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $filters = array_filter($filters, fn ($value) => $value !== null && $value !== '');

        $readable = $this->readablePath($filters);

        if ($readable !== null) {
            $rest = Arr::except($request->query(), ['aspirant', 'party', 'year', 'month', 'search']);

            return redirect()->to($rest === [] ? $readable : $readable.'?'.Arr::query($rest), 301);
        }

        return $this->render([
            'candidate' => isset($filters['aspirant']) ? $this->publicCandidate($filters['aspirant']) : null,
            'party' => isset($filters['party']) ? $this->publicParty($filters['party']) : null,
            'year' => $filters['year'] ?? null,
            'month' => isset($filters['year']) ? ($filters['month'] ?? null) : null,
            'search' => $filters['search'] ?? null,
        ]);
    }

    public function aspirant(string $candidate): View
    {
        return $this->render(['candidate' => $this->publicCandidate($candidate)]);
    }

    public function party(string $party): View
    {
        return $this->render(['party' => $this->publicParty($party)]);
    }

    public function period(int $year, ?int $month = null): View
    {
        abort_if($month !== null && ($month < 1 || $month > 12), 404);

        return $this->render(['year' => $year, 'month' => $month]);
    }

    public function show(Request $request, string $video): View
    {
        $model = Video::query()->where('slug', $video)->firstOrFail();

        // Drafts are only visible to staff, as a preview.
        abort_unless($model->isPublished() || $request->user()?->isAdmin(), 404);

        if ($model->isPublished()) {
            $this->viewTracker->track($model, $request);
        }

        return view('videos.public.show', $this->library->show($model));
    }

    private function render(array $scope): View
    {
        return view('videos.public.index', $this->library->listing($scope));
    }

    /**
     * The readable path for a query that holds exactly one filter (a year
     * may bring its month), or null when the query must stay as it is.
     */
    private function readablePath(array $filters): ?string
    {
        if (isset($filters['search']) || count(Arr::only($filters, ['aspirant', 'party', 'year'])) !== 1) {
            return null;
        }

        if (isset($filters['aspirant'])) {
            return route('videos.public.aspirant', $filters['aspirant']);
        }

        if (isset($filters['party'])) {
            return route('videos.public.party', $filters['party']);
        }

        return route('videos.public.period', array_filter([
            'year' => $filters['year'],
            'month' => isset($filters['month']) ? str_pad((string) $filters['month'], 2, '0', STR_PAD_LEFT) : null,
        ]));
    }

    private function publicCandidate(string $slug): Candidate
    {
        return Candidate::query()
            ->where('slug', $slug)
            ->where('approval_status', 'approved')
            ->firstOrFail(['id', 'name', 'slug', 'profile_picture']);
    }

    private function publicParty(string $slug): PoliticalParty
    {
        return PoliticalParty::query()->published()->where('slug', $slug)->firstOrFail(['id', 'name', 'slug', 'abbreviation', 'logo']);
    }
}
