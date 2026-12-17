<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CandidateFilterRequest;
use App\Http\Requests\Admin\CandidateSearchRequest;
use App\Http\Requests\Admin\CandidateStoreRequest;
use App\Http\Requests\Admin\CandidateUpdateRequest;
use App\Http\Requests\Admin\ImportCandidatesRequest;
use App\Http\Requests\Admin\BulkApproveCandidatesRequest;
use App\Http\Requests\Admin\UpdateCandidateApprovalRequest;
use App\Http\Requests\Admin\UpdateCandidateFeaturedRequest;
use App\Http\Requests\Admin\StoreCandidateAccountRequest;
use App\Http\Requests\Admin\UpdateCandidatePasswordRequest;
use App\Http\Requests\Web\PublicAspirantFilterRequest;
use App\Models\Candidate;
use App\Models\CandidateTransferRun;
use App\Models\Constituency;
use App\Models\County;
use App\Models\Ward;
use App\Services\Admin\CandidateAccountPasswordService;
use App\Services\Admin\CandidateClaimLinkService;
use App\Services\Admin\CandidateDuplicateService;
use App\Services\Admin\CandidateService;
use App\Services\Admin\CandidateTransferService;
use App\Services\Web\CandidateSeoService;
use App\Services\Web\PublicCountyService;
use App\Services\Web\UserLinkService;
use App\Services\Web\ViewTracker;
use App\Support\AspirantUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use App\Services\Web\AspirantFundingService;
use App\Services\Web\CandidateWebsiteService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CandidateController extends Controller
{
    public function __construct(
        private CandidateService $candidateService,
        private CandidateTransferService $candidateTransferService,
        private CandidateClaimLinkService $claimLinkService,
        private CandidateSeoService $candidateSeo,
        private UserLinkService $userLinkService,
        private PublicCountyService $publicCountyService,
        private ViewTracker $viewTracker,
        private CandidateAccountPasswordService $accountPasswordService,
        private CandidateDuplicateService $duplicates,
    ) {}

    public function index(CandidateFilterRequest $request): View
    {
        $candidates = $this->candidateService->getPaginatedCandidates(15, $request->filters());

        return view('candidates.index', [
            ...$this->candidateService->getFormData(),
            'candidates' => $candidates,
            'duplicateKeys' => array_flip($this->duplicates->duplicateKeysAmong($candidates->items())),
            'duplicateGroupCount' => $this->duplicates->groupCount(),
            'locationOptions' => $this->candidateService->locationFilterOptions($request->filters()),
            'transferRuns' => $this->candidateTransferService->recentRuns(),
        ]);
    }

    public function search(CandidateSearchRequest $request): JsonResponse
    {
        return response()->json([
            'results' => $this->candidateService->searchOptions($request->term()),
        ]);
    }

    public function create(): View
    {
        return view('candidates.create', $this->candidateService->getFormData());
    }

    public function store(CandidateStoreRequest $request): RedirectResponse
    {
        $candidate = $this->candidateService->createCandidate(
            $this->candidateService->withPermittedSupportContacts($request->candidateData(), null, $request->user()),
            $request->file('profile_picture'),
            $request->file('cover_photo'),
            $request->file('campaign_poster'),
            null,
            $request->file('campaign_skiza_audio')
        );

        if (! $request->wantsAccount()) {
            return redirect()->route('candidates.index')
                ->with('success', 'Aspirant added successfully.');
        }

        try {
            $account = $this->accountPasswordService->createAccount(
                $candidate,
                (string) $request->validated('account_email'),
                $request->validated('account_password'),
            );
        } catch (ValidationException $exception) {
            return redirect(route('candidates.edit', $candidate).'#account')
                ->withErrors($exception->errors())
                ->with('warning', 'Aspirant added, but the login account was not created.');
        }

        return $this->accountCreatedRedirect($candidate, $account, 'Aspirant added with a login account.');
    }

    public function storeAccount(StoreCandidateAccountRequest $request, Candidate $candidate): RedirectResponse
    {
        try {
            $account = $this->accountPasswordService->createAccount(
                $candidate,
                (string) $request->validated('account_email'),
                $request->validated('account_password'),
            );
        } catch (ValidationException $exception) {
            return redirect(route('candidates.edit', $candidate).'#account')
                ->withErrors($exception->errors())
                ->withInput();
        }

        return $this->accountCreatedRedirect($candidate, $account, 'Login account created for '.$candidate->name.'.');
    }

    /**
     * Show the credentials once on the account tab. A password the admin
     * typed is not echoed back; a generated one must be, or nobody knows it.
     */
    private function accountCreatedRedirect(Candidate $candidate, array $account, string $message): RedirectResponse
    {
        return redirect(route('candidates.edit', $candidate).'#account')
            ->with('success', $message)
            ->with('account_credentials', [
                'email' => $account['user']->email,
                'password' => $account['generated'] ? $account['password'] : null,
            ]);
    }

    public function edit(Candidate $candidate): View
    {
        return view('candidates.edit', $this->candidateService->getEditData($candidate));
    }

    public function update(CandidateUpdateRequest $request, Candidate $candidate): RedirectResponse
    {
        $this->candidateService->updateCandidate(
            $candidate,
            $this->candidateService->withPermittedSupportContacts($request->validated(), $candidate, $request->user()),
            $request->file('profile_picture'),
            $request->file('cover_photo'),
            $request->file('campaign_poster'),
            null,
            $request->file('campaign_skiza_audio')
        );

        return redirect(route('candidates.edit', $candidate).'#'.$request->activeTab())
            ->with('success', 'Aspirant updated successfully.');
    }

    public function toggleFeatured(UpdateCandidateFeaturedRequest $request, Candidate $candidate): JsonResponse
    {
        $this->candidateService->setFeatured($candidate, $request->boolean('featured'));

        return response()->json([
            'success' => true,
            'featured' => $candidate->featured,
        ]);
    }

    public function updateApproval(UpdateCandidateApprovalRequest $request, Candidate $candidate): RedirectResponse
    {
        $status = $request->validated('status');
        $this->candidateService->updateApprovalStatus($candidate, $status);

        return back()->with('success', 'Aspirant '.$status.' successfully.');
    }

    public function bulkApprove(BulkApproveCandidatesRequest $request): RedirectResponse
    {
        $approved = $this->candidateService->approveMany($request->validated('candidates'));

        return back()->with('success', $approved === 0
            ? 'The selected aspirants were already approved.'
            : $approved.' '.($approved === 1 ? 'aspirant' : 'aspirants').' approved.');
    }

    public function sendClaimLink(Candidate $candidate): RedirectResponse
    {
        $warning = $this->claimLinkService->send($candidate);

        if ($warning !== null) {
            return back()->with('warning', $warning);
        }

        return back()->with('success', 'Claim link queued for '.$candidate->email.'.');
    }

    public function updatePassword(UpdateCandidatePasswordRequest $request, Candidate $candidate): RedirectResponse
    {
        $warning = $this->accountPasswordService->changePassword($candidate, (string) $request->validated('password'));

        if ($warning !== null) {
            return redirect(route('candidates.edit', $candidate).'#account')->with('warning', $warning);
        }

        return redirect(route('candidates.edit', $candidate).'#account')
            ->with('success', 'Password changed for '.$candidate->name.'.');
    }

    public function sendPasswordReset(Candidate $candidate): RedirectResponse
    {
        $warning = $this->accountPasswordService->sendResetLink($candidate);

        if ($warning !== null) {
            return redirect(route('candidates.edit', $candidate).'#account')->with('warning', $warning);
        }

        return redirect(route('candidates.edit', $candidate).'#account')
            ->with('success', 'Password reset link sent to the aspirant email address.');
    }

    public function destroy(Request $request, Candidate $candidate): RedirectResponse|JsonResponse
    {
        $this->candidateService->deleteCandidate($candidate);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Aspirant deleted successfully.',
            ]);
        }

        return redirect()->route('candidates.index')
            ->with('success', 'Aspirant deleted successfully.');
    }

    public function publicIndex(PublicAspirantFilterRequest $request): RedirectResponse|View
    {
        $filters = $request->validated();

        // Old query links such as ?position=4&bloc=3 move permanently to the
        // readable path, so search engines index one URL per listing.
        $readable = AspirantUrl::for($filters);

        if (! str_contains($readable, '?') && rtrim($readable, '/') !== rtrim(route('aspirants.public'), '/')) {
            $rest = Arr::except($request->query(), array_keys($request->rules()));

            return redirect()->to($rest === [] ? $readable : $readable.'?'.Arr::query($rest), 301);
        }

        return $this->renderPublicIndex($filters);
    }

    /**
     * Readable listing URL: /aspirants/mp/nairobi/dagoretti-north.
     */
    public function publicArea(Request $request, string $position, ?string $county = null, ?string $constituency = null, ?string $ward = null): View
    {
        return $this->renderArea($request, ['position' => $position], $county, $constituency, $ward);
    }

    /**
     * Readable county listing URL: /aspirants/county/nairobi and
     * /aspirants/county/nairobi/dagoretti-north.
     */
    public function publicCountyArea(Request $request, string $county, ?string $constituency = null, ?string $ward = null): View
    {
        return $this->renderArea($request, [], $county, $constituency, $ward);
    }

    /**
     * Readable region listing URL: /aspirants/region/mt-kenya.
     */
    public function publicRegion(Request $request, string $bloc): View
    {
        return $this->renderArea($request, ['bloc' => $this->blocIdForSlug($bloc)]);
    }

    /**
     * Readable region listing URL for one position: /aspirants/governor/region/mt-kenya.
     */
    public function publicPositionRegion(Request $request, string $position, string $bloc): View
    {
        return $this->renderArea($request, ['position' => $position, 'bloc' => $this->blocIdForSlug($bloc)]);
    }

    private function blocIdForSlug(string $slug): int
    {
        $id = AspirantUrl::blocIdForSlug($slug);
        abort_if($id === null, 404);

        return $id;
    }

    /**
     * The path slugs are turned back into the names the candidates store.
     */
    private function renderArea(Request $request, array $filters, ?string $county = null, ?string $constituency = null, ?string $ward = null): View
    {
        if ($county !== null) {
            $filters['county'] = $this->countyNameForSlug($county);
            abort_if($filters['county'] === null, 404);
        }

        if ($constituency !== null) {
            $filters['constituency'] = $this->constituencyNameForSlug((string) $filters['county'], $constituency);
            abort_if($filters['constituency'] === null, 404);
        }

        if ($ward !== null) {
            $filters['ward'] = $this->wardNameForSlug((string) $filters['constituency'], $ward);
            abort_if($filters['ward'] === null, 404);
        }

        return $this->renderPublicIndex($filters, $request);
    }

    /**
     * A readable path passes its filters in $request so the page sections read
     * them as they would on a query-string listing. They are merged only after
     * the listing is built, so pagination links keep the clean path.
     */
    private function renderPublicIndex(array $filters, ?Request $request = null): View
    {
        $data = $this->candidateService->getPublicIndex($filters, 30);
        $data['nationalLinks'] = $this->userLinkService->forNational();

        $request?->merge($filters);

        $this->candidateSeo->applyForIndex($filters);

        return view('aspirants.public.index', $data);
    }

    /**
     * Candidates keep a county as free text, so the slug is matched against
     * the values they actually store before the county table.
     */
    private function countyNameForSlug(string $slug): ?string
    {
        $stored = Candidate::query()
            ->where('approval_status', 'approved')
            ->whereNotNull('county')
            ->where('county', '!=', '')
            ->distinct()
            ->pluck('county')
            ->first(fn ($name): bool => Str::slug((string) $name) === $slug);

        if ($stored !== null) {
            return (string) $stored;
        }

        return County::query()
            ->get(['name'])
            ->first(fn (County $county): bool => Str::slug($county->name) === $slug)
            ?->name;
    }

    private function constituencyNameForSlug(string $countyName, string $slug): ?string
    {
        $stored = Candidate::query()
            ->where('approval_status', 'approved')
            ->where('county', $countyName)
            ->whereNotNull('constituency')
            ->where('constituency', '!=', '')
            ->distinct()
            ->pluck('constituency')
            ->first(fn ($name): bool => Str::slug((string) $name) === $slug);

        if ($stored !== null) {
            return (string) $stored;
        }

        return Constituency::query()
            ->whereHas('county', fn ($query) => $query->where('name', $countyName))
            ->get(['name'])
            ->first(fn (Constituency $constituency): bool => Str::slug($constituency->name) === $slug)
            ?->name;
    }

    private function wardNameForSlug(string $constituencyName, string $slug): ?string
    {
        $stored = Candidate::query()
            ->where('approval_status', 'approved')
            ->where('constituency', $constituencyName)
            ->whereNotNull('ward')
            ->where('ward', '!=', '')
            ->distinct()
            ->pluck('ward')
            ->first(fn ($name): bool => Str::slug((string) $name) === $slug);

        if ($stored !== null) {
            return (string) $stored;
        }

        return Ward::query()
            ->whereHas('constituency', fn ($query) => $query->where('name', $constituencyName))
            ->get(['name'])
            ->first(fn (Ward $ward): bool => Str::slug($ward->name) === $slug)
            ?->name;
    }

    public function publicShow(Request $request, Candidate $candidate, AspirantFundingService $funding, CandidateWebsiteService $websites): RedirectResponse|View
    {
        abort_unless($this->candidateService->isPubliclyVisible($candidate), 404);

        if ($this->candidateService->hasStaleSlug($candidate, $request->segment(2))) {
            return redirect()->route('aspirants.show', $candidate, 301);
        }

        $candidate = $this->candidateService->getPublicShow($candidate);

        $this->viewTracker->track($candidate, $request);
        $this->candidateSeo->applyForShow($candidate);

        return view('aspirants.public.show', [
            'candidate' => $candidate,
            'candidateLinks' => $this->userLinkService->forCandidate($candidate),
            'candidateCounty' => $this->publicCountyService->countyFor($candidate),
            'fundingSummary' => $candidate->slug ? $funding->profileSummary($candidate) : null,
            'electionWording' => $this->candidateSeo->profileWording($candidate),
            'websiteSite' => $websiteSite = $websites->viewerSite($candidate),
            'canManageWebsite' => $websites->canManage($request->user(), $candidate),
            'webDesignService' => $websiteSite ? null : $websites->webDesignService(),
        ]);
    }

    public function importTemplate(): BinaryFileResponse
    {
        $form = $this->candidateService->getFormData();

        return $this->candidateTransferService->importTemplateResponse($form['positions'], $form['politicalParties']);
    }

    public function import(ImportCandidatesRequest $request): RedirectResponse
    {
        $this->candidateTransferService->queueImport($request->file('file'), $request->user()->getKey());

        return redirect()->route('candidates.index')
            ->with('success', 'The aspirant import has been queued. Results will appear in the Import / Export panel below.');
    }

    public function export(CandidateFilterRequest $request): RedirectResponse
    {
        $this->candidateTransferService->queueExport(
            $request->filters(),
            $request->user()->getKey(),
            null,
            $request->includeImages()
        );

        return back()->with('success', 'The aspirant export has been queued. The download link will appear in the Import / Export panel below.');
    }

    public function exportClaimed(Request $request): RedirectResponse
    {
        $this->candidateTransferService->queueClaimedAccountsExport(
            $request->user()->getKey(),
            $request->boolean('include_images', true)
        );

        return back()->with('success', 'The claimed accounts export has been queued. The download link will appear in the Import / Export panel below.');
    }

    public function exportDownload(CandidateTransferRun $run): StreamedResponse|BinaryFileResponse
    {
        return $this->candidateTransferService->downloadResponse($run);
    }

    public function cancelExport(Request $request, CandidateTransferRun $run): JsonResponse|RedirectResponse
    {
        $cancelled = $this->candidateTransferService->cancelExport($run);

        if ($request->expectsJson()) {
            return response()->json($this->candidateTransferService->statusPayload($run->fresh()), $cancelled ? 200 : 409);
        }

        return back()->with(
            $cancelled ? 'success' : 'warning',
            $cancelled ? 'The export was stopped.' : 'That export had already finished, so there was nothing to stop.'
        );
    }

    public function transferStatus(CandidateTransferRun $run): JsonResponse
    {
        return response()->json($this->candidateTransferService->statusPayload($run));
    }

    public function publishImport(Candidate $candidate): RedirectResponse
    {
        return $this->reviewImport(
            fn () => $this->candidateService->publishImportedCandidate($candidate),
            $candidate->name.' published.'
        );
    }

    public function discardImport(Candidate $candidate): RedirectResponse
    {
        return $this->reviewImport(
            fn () => $this->candidateService->discardImportedCandidate($candidate),
            $candidate->name.' discarded.'
        );
    }

    /**
     * Flash the first validation message when an import review action is refused.
     */
    private function reviewImport(callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (ValidationException $e) {
            return back()->with('warning', collect($e->errors())->flatten()->first());
        }

        return back()->with('success', $success);
    }
}
