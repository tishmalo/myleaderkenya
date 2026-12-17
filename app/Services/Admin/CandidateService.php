<?php

namespace App\Services\Admin;

use App\Exceptions\ExportCancelled;
use App\Contracts\Repositories\Admin\CandidateRepositoryInterface;
use App\Contracts\Repositories\Admin\CandidateSmsSettingRepositoryInterface;
use App\Contracts\Repositories\Web\AspirantSupportRepositoryInterface;
use App\Models\Bloc;
use App\Models\Candidate;
use App\Models\SupportGroupType;
use App\Models\Constituency;
use App\Models\County;
use App\Models\Ward;
use App\Models\PoliticalParty;
use App\Models\Position;
use App\Models\User;
use App\Support\Spreadsheet\SpreadsheetReader;
use App\Support\Spreadsheet\XlsxWriter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CandidateService
{
    public function __construct(
        private CandidateRepositoryInterface $candidateRepository,
        private CandidateSmsSettingRepositoryInterface $smsSettingRepository,
        private SettingService $settingService,
        private AspirantSupportRepositoryInterface $aspirantSupports
    ) {}

    // -------------------------------------------------------------------------
    // Admin CRUD
    // -------------------------------------------------------------------------

    public function getPaginatedCandidates(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->candidateRepository->paginate($perPage, $filters);
    }

    /**
     * Candidate options for the admin typeahead widgets.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchOptions(string $term, int $limit = 20): array
    {
        return $this->candidateRepository
            ->searchOptions(trim($term), $limit)
            ->map(fn (Candidate $candidate): array => [
                'id' => $candidate->id,
                'name' => $candidate->name,
                'nickname' => $candidate->nick_name,
                'text' => trim($candidate->name.($candidate->nick_name ? ' ('.$candidate->nick_name.')' : '')),
                'image_url' => null,
                'position' => null,
                'party' => null,
                'jurisdiction' => null,
            ])
            ->all();
    }

    public function getApprovedAspirantsForApi(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 50);

        return $this->candidateRepository->paginateApprovedForApi($filters, $perPage);
    }

    public function getAdminDonationData(Candidate $candidate): array
    {
        return [
            'donations' => $this->aspirantSupports->forCandidateAdmin((int) $candidate->id),
            'donationTotals' => $this->aspirantSupports->adminTotalsForCandidate((int) $candidate->id),
        ];
    }

    /**
     * Every variable the admin edit screen needs.
     */
    public function getEditData(Candidate $candidate): array
    {
        return array_merge(
            $this->getFormData(),
            $this->getAdminDonationData($candidate),
            ['candidate' => $this->candidateRepository->loadForEdit($candidate)]
        );
    }

    /**
     * Drop the support contacts the actor is not allowed to create, update or delete.
     */
    public function withPermittedSupportContacts(array $data, ?Candidate $candidate, ?User $user): array
    {
        if (! array_key_exists('support_contacts', $data)) {
            return $data;
        }

        $contacts = collect($data['support_contacts'] ?? []);

        if (! $candidate) {
            if (! $user?->canAccess('support-groups.create')) {
                unset($data['support_contacts']);
            }

            return $data;
        }

        $existingIds = $candidate->supportContacts()->pluck('id')->map(fn ($id) => (string) $id);
        $submittedIds = $contacts->pluck('id')->filter()->map(fn ($id) => (string) $id);

        $requiresCreate = $contacts->contains(fn (array $contact) => empty($contact['id']));
        $requiresUpdate = $submittedIds->intersect($existingIds)->isNotEmpty();
        $requiresDelete = $existingIds->diff($submittedIds)->isNotEmpty();

        $allowed = (! $requiresCreate || $user?->canAccess('support-groups.create'))
            && (! $requiresUpdate || $user?->canAccess('support-groups.update'))
            && (! $requiresDelete || $user?->canAccess('support-groups.delete'));

        if (! $allowed) {
            unset($data['support_contacts']);
        }

        return $data;
    }

    public function createCandidate(array $data, ?UploadedFile $picture = null, ?UploadedFile $coverPhoto = null, ?UploadedFile $campaignPoster = null, ?UploadedFile $campaignVideo = null, ?UploadedFile $campaignSkizaAudio = null): Candidate
    {
        $smsSettings = $this->extractSmsSettings($data);
        $supportContacts = $this->extractSupportContacts($data);
        $data = $this->normalizeCandidateData($data);

        $identity = implode('|', [
            Str::lower(trim((string) ($data['name'] ?? ''))),
            (string) ($data['position_id'] ?? ''),
            (string) ($data['political_party_id'] ?? ''),
        ]);
        $lock = Cache::lock('candidate-create:'.hash('sha256', $identity), 15);

        if (! $lock->get()) {
            throw ValidationException::withMessages([
                'name' => 'This aspirant profile is already being submitted. Please wait and search for the existing profile.',
            ]);
        }

        try {
            if ($this->candidateRepository->findPotentialDuplicate($data)) {
                throw ValidationException::withMessages([
                    'name' => 'A matching aspirant profile already exists. Search for and claim the existing profile instead of submitting it again.',
                ]);
            }

            if ($picture) {
                $data['profile_picture'] = $this->storeCandidateImage($picture, 'candidates');
            }
            if ($coverPhoto) {
                $data['cover_photo'] = $this->storeCandidateImage($coverPhoto, 'candidates/covers');
            }
            if ($campaignPoster) {
                $data['campaign_poster'] = $this->storeCandidateImage($campaignPoster, 'candidates/posters');
            }
            if ($campaignVideo) {
                $data['campaign_video'] = $this->storeCandidateImage($campaignVideo, 'candidates/videos');
            }
            if ($campaignSkizaAudio) {
                $data['campaign_skiza_audio'] = $this->storeCandidateImage($campaignSkizaAudio, 'candidates/audio');
            }

            $candidate = $this->candidateRepository->create($data);
            $this->saveSmsSettings($candidate, $smsSettings);
            $this->syncSupportContacts($candidate, $supportContacts);

            return $candidate;
        } finally {
            $lock->release();
        }
    }

    public function updateCandidate(Candidate $candidate, array $data, ?UploadedFile $picture = null, ?UploadedFile $coverPhoto = null, ?UploadedFile $campaignPoster = null, ?UploadedFile $campaignVideo = null, ?UploadedFile $campaignSkizaAudio = null): bool
    {
        $smsSettings = $this->extractSmsSettings($data);
        $supportContacts = $this->extractSupportContacts($data);
        $data = $this->normalizeCandidateData($data);

        if ($picture) {
            if ($candidate->profile_picture) {
                $this->deleteCandidatePicture($candidate->profile_picture);
            }
            $data['profile_picture'] = $this->storeCandidateImage($picture, 'candidates');
        }

        if ($coverPhoto) {
            if ($candidate->cover_photo) {
                $this->deleteCandidatePicture($candidate->cover_photo);
            }
            $data['cover_photo'] = $this->storeCandidateImage($coverPhoto, 'candidates/covers');
        }

        if ($campaignPoster) {
            if ($candidate->campaign_poster) {
                $this->deleteCandidatePicture($candidate->campaign_poster);
            }
            $data['campaign_poster'] = $this->storeCandidateImage($campaignPoster, 'candidates/posters');
        }

        if ($campaignVideo) {
            if ($candidate->campaign_video) {
                $this->deleteCandidatePicture($candidate->campaign_video);
            }
            $data['campaign_video'] = $this->storeCandidateImage($campaignVideo, 'candidates/videos');
        }

        if ($campaignSkizaAudio) {
            if ($candidate->campaign_skiza_audio) {
                $this->deleteCandidatePicture($candidate->campaign_skiza_audio);
            }
            $data['campaign_skiza_audio'] = $this->storeCandidateImage($campaignSkizaAudio, 'candidates/audio');
        }

        $updated = $this->candidateRepository->update($candidate, $data);
        $this->saveSmsSettings($candidate, $smsSettings);
        $this->syncSupportContacts($candidate, $supportContacts);

        return $updated;
    }

    public function deleteCandidate(Candidate $candidate): bool
    {
        if ($candidate->profile_picture) {
            $this->deleteCandidatePicture($candidate->profile_picture);
        }

        if ($candidate->cover_photo) {
            $this->deleteCandidatePicture($candidate->cover_photo);
        }

        if ($candidate->campaign_poster) {
            $this->deleteCandidatePicture($candidate->campaign_poster);
        }

        if ($candidate->campaign_video) {
            $this->deleteCandidatePicture($candidate->campaign_video);
        }

        if ($candidate->campaign_skiza_audio) {
            $this->deleteCandidatePicture($candidate->campaign_skiza_audio);
        }

        return $this->candidateRepository->delete($candidate);
    }
    public function updateApprovalStatus(Candidate $candidate, string $status): bool
    {
        if (! in_array($status, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'status' => 'The selected approval status is invalid.',
            ]);
        }

        return $this->candidateRepository->update($candidate, [
            'approval_status' => $status,
        ]);
    }

    /**
     * Approve every selected aspirant that is not approved yet, one at a time
     * so each change is audited like a single approval.
     *
     * @return int how many aspirants were approved
     */
    public function approveMany(array $ids): int
    {
        $candidates = $this->candidateRepository->unapprovedAmong(array_map('intval', $ids));

        foreach ($candidates as $candidate) {
            $this->candidateRepository->update($candidate, ['approval_status' => 'approved']);
        }

        return $candidates->count();
    }

    public function setFeatured(Candidate $candidate, bool $featured): bool
    {
        return $this->candidateRepository->update($candidate, ['featured' => $featured]);
    }

    private function storeCandidateImage(UploadedFile $picture, string $directoryName): string
    {
        $directory = storage_path('app/public/' . trim($directoryName, '/'));

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $extension = $picture->getClientOriginalExtension() ?: $picture->extension() ?: 'jpg';
        $filename = Str::uuid()->toString() . '.' . strtolower($extension);

        $picture->move($directory, $filename);

        return trim($directoryName, '/') . '/' . $filename;
    }

    private function deleteCandidatePicture(?string $path): void
    {
        if (! $path) {
            return;
        }

        $fullPath = storage_path('app/public/' . ltrim($path, '/'));

        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }

    private function normalizeCandidateData(array $data): array
    {
        unset($data['support_contacts'], $data['sms_enabled'], $data['sms_provider'], $data['sms_base_url'], $data['sms_sender_name'], $data['sms_username'], $data['sms_password'], $data['profile_picture'], $data['cover_photo'], $data['campaign_poster'], $data['campaign_video'], $data['campaign_skiza_audio']);

        if (! Schema::hasColumn('candidates', 'political_party_id')) {
            unset($data['political_party_id']);
        }

        if (! Schema::hasColumn('candidates', 'approval_status')) {
            unset($data['approval_status']);
        }

        if (! Schema::hasColumn('candidates', 'is_imported')) {
            unset($data['is_imported']);
        }

        if (! Schema::hasColumn('candidates', 'import_status')) {
            unset($data['import_status']);
        }

        if (! Schema::hasColumn('candidates', 'linked_candidate_id')) {
            unset($data['linked_candidate_id']);
        }

        $socialFields = ['facebook_url', 'x_url', 'instagram_url', 'tiktok_url', 'youtube_url', 'whatsapp_group_url', 'linkedin_url', 'palscity_url', 'website_url'];

        foreach ($socialFields as $field) {
            if (! Schema::hasColumn('candidates', $field)) {
                if (filled($data[$field] ?? null)) {
                    throw ValidationException::withMessages([
                        $field => 'Social media fields are not ready yet. Apply the social links database migration, then save again.',
                    ]);
                }

                unset($data[$field]);
            }
        }
        foreach (['campaign_video_url', 'campaign_song_url'] as $field) {
            if (! Schema::hasColumn('candidates', $field)) {
                if (filled($data[$field] ?? null)) {
                    throw ValidationException::withMessages([
                        $field => 'Campaign media links are not ready yet. Apply the campaign media migration, then save again.',
                    ]);
                }

                unset($data[$field]);
            }
        }

        foreach (['country', 'county', 'constituency', 'ward'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = $this->normalizeLocationValue($data[$field]);
            }
        }

        return $data;
    }

    private function normalizeLocationValue($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value['name'] ?? $value['label'] ?? null;
        }

        if (is_object($value)) {
            return $value->name ?? $value->label ?? null;
        }

        $value = trim((string) $value);
        if ($value === '[object Object]') {
            return null;
        }

        if (str_starts_with($value, '{')) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded['name'] ?? $decoded['label'] ?? null;
            }
        }

        return $value;
    }

    private function extractSupportContacts(array $data): ?array
    {
        if (! array_key_exists('support_contacts', $data)) {
            return null;
        }

        return collect((array) $data['support_contacts'])
            ->filter(function (array $contact): bool {
                return filled($contact['support_group_type_id'] ?? null)
                    || filled($contact['name'] ?? null)
                    || filled($contact['email'] ?? null)
                    || filled($contact['phone'] ?? null);
            })
            ->values()
            ->all();
    }

    private function syncSupportContacts(Candidate $candidate, ?array $contacts): void
    {
        if ($contacts === null) {
            return;
        }

        $keptIds = [];

        foreach ($contacts as $contact) {
            $payload = [
                'support_group_type_id' => (int) $contact['support_group_type_id'],
                'name' => trim((string) $contact['name']),
                'email' => $contact['email'] ?? null,
                'phone' => $contact['phone'] ?? null,
            ];

            $contactId = (int) ($contact['id'] ?? 0);
            $model = $contactId > 0
                ? $candidate->supportContacts()->whereKey($contactId)->first()
                : null;

            if ($model) {
                $model->fill($payload)->save();
            } else {
                $model = $candidate->supportContacts()->create($payload);
            }

            $keptIds[] = $model->id;
        }

        $candidate->supportContacts()
            ->when($keptIds !== [], fn ($query) => $query->whereNotIn('id', $keptIds))
            ->delete();
    }
    private function extractSmsSettings(array $data): array
    {
        return [
            'enabled' => (bool) ($data['sms_enabled'] ?? false),
            'provider' => $data['sms_provider'] ?? 'infobip',
            'base_url' => $data['sms_base_url'] ?? null,
            'sender_name' => $data['sms_sender_name'] ?? null,
            'username' => $data['sms_username'] ?? null,
            'password' => $data['sms_password'] ?? null,
        ];
    }

    private function saveSmsSettings(Candidate $candidate, array $settings): void
    {
        if (! Schema::hasTable('candidate_sms_settings')) {
            return;
        }

        $existing = $this->smsSettingRepository->findForCandidate($candidate);

        if (blank($settings['password'] ?? null) && $existing) {
            unset($settings['password']);
        }

        if (
            ! $settings['enabled']
            && blank($settings['base_url'] ?? null)
            && blank($settings['sender_name'] ?? null)
            && blank($settings['username'] ?? null)
            && blank($settings['password'] ?? null)
            && ! $existing
        ) {
            return;
        }

        $this->smsSettingRepository->upsertForCandidate($candidate, $settings);
    }

    // -------------------------------------------------------------------------
    // Form dropdowns
    // -------------------------------------------------------------------------

    /**
     * @return array{counties: Collection, constituencies: Collection, wards: Collection}
     */
    public function locationFilterOptions(array $filters): array
    {
        return $this->candidateRepository->locationFilterOptions(
            $filters['county'] ?? null,
            $filters['constituency'] ?? null,
        );
    }

    public function getFormData(): array
    {
        return [
            'positions' => $this->candidateRepository->allPositions(),
            'politicalParties' => $this->candidateRepository->allPoliticalParties(),
            'supportGroupTypes' => SupportGroupType::active()->ordered()->get(),
        ];
    }

    // -------------------------------------------------------------------------
    // Public-facing pages
    // -------------------------------------------------------------------------

    public function getPublicIndex(array $filters, int $perPage = 30): array
    {
        $showPositionGroups = empty($filters['position']);
        $positionGroups = $showPositionGroups
            ? $this->candidateRepository->publicPositionGroups($filters, 20)
                ->filter(fn (array $group): bool => $this->publicPositionOrder($group['position']->name) < 999)
                ->sortBy(fn (array $group): int => $this->publicPositionOrder($group['position']->name))
                ->values()
            : collect();

        $showCountyGroups = empty($filters['county'])
            && $this->usesCountyLanding($filters['position'] ?? null);

        $showConstituencyGroups = ! empty($filters['county'])
            && empty($filters['constituency'])
            && ($this->isMpPosition($filters['position'] ?? null) || $this->isMcaPosition($filters['position'] ?? null));

        $showWardGroups = ! empty($filters['constituency'])
            && empty($filters['ward'])
            && $this->isMcaPosition($filters['position'] ?? null);

        $showLocationGroups = $showCountyGroups || $showConstituencyGroups || $showWardGroups;

        $locationGroups = collect();
        $locationGroupLabel = 'counties';
        if ($showCountyGroups) {
            $locationGroups = $this->candidateRepository->publicCountyGroups($filters, 5, true, false);
            $locationGroupLabel = 'counties';
        } elseif ($showConstituencyGroups) {
            $locationGroups = $this->candidateRepository->publicConstituencyGroups($filters, 5, true, false);
            $locationGroupLabel = 'constituencies';
        } elseif ($showWardGroups) {
            $locationGroups = $this->candidateRepository->publicWardGroups($filters, 5, true, false);
            $locationGroupLabel = 'wards';
        }

        $showCountyAspirantGroups = empty($filters['county'])
            && ! $showCountyGroups
            && $this->usesCountyAspirantGroups($filters['position'] ?? null);

        $showConstituencyAspirantGroups = false;

        $showWardAspirantGroups = false;

        $showAspirantGroups = $showCountyAspirantGroups
            || $showConstituencyAspirantGroups
            || $showWardAspirantGroups;

        $aspirantGroups = collect();
        if ($showCountyAspirantGroups) {
            $aspirantGroups = $this->candidateRepository->publicCountyGroups($filters, 5);
        } elseif ($showConstituencyAspirantGroups) {
            $aspirantGroups = $this->candidateRepository->publicConstituencyGroups($filters, 5);
        } elseif ($showWardAspirantGroups) {
            $aspirantGroups = $this->candidateRepository->publicWardGroups($filters, 5);
        }

        $countyNavigation = collect();
        if (! $showPositionGroups
            && ! $showLocationGroups
            && ! $showAspirantGroups
            && filled($filters['position'] ?? null)
            && filled($filters['county'] ?? null)) {
            $countyNavigation = $this->candidateRepository->publicAlternativeCountyGroups(
                $filters,
                (string) $filters['county']
            );
        }

        return [
            'candidates' => $showPositionGroups || $showLocationGroups || $showAspirantGroups
                ? new \Illuminate\Pagination\LengthAwarePaginator(collect(), 0, $perPage)
                : $this->candidateRepository->filterPublic($filters, $perPage),
            'positionGroups' => $positionGroups,
            'showPositionGroups' => $showPositionGroups,
            'countyGroups' => $showCountyGroups ? $locationGroups : collect(),
            'locationGroups' => $locationGroups,
            'locationGroupLabel' => $locationGroupLabel,
            'showLocationGroups' => $showLocationGroups,
            'aspirantGroups' => $aspirantGroups,
            'showCountyGroups' => $showCountyGroups,
            'showConstituencyGroups' => $showConstituencyGroups,
            'showWardGroups' => $showWardGroups,
            'showCountyAspirantGroups' => $showCountyAspirantGroups,
            'showConstituencyAspirantGroups' => $showConstituencyAspirantGroups,
            'showWardAspirantGroups' => $showWardAspirantGroups,
            'showAspirantGroups' => $showAspirantGroups,
            'countyNavigation' => $countyNavigation,
            'positions'  => $this->candidateRepository->allPositions(),
            'politicalParties' => $this->candidateRepository->allPoliticalParties(),
            'supportGroupTypes' => SupportGroupType::active()->ordered()->get(),
            'countries' => $this->candidateRepository->allCountries(),
            'counties'   => $this->candidateRepository->allCounties(),
            'constituencies' => $this->candidateRepository->allConstituencies($filters['county'] ?? null),
            'wards' => $this->candidateRepository->allWards($filters['constituency'] ?? null),
            'aspirantSeo' => $this->aspirantSeo($filters),
        ];
    }

    private function publicPositionOrder(string $position): int
    {
        $key = strtolower(str_replace(['_', '-'], ' ', trim($position)));
        $key = preg_replace('/\s+/', ' ', $key);

        return match ($key) {
            'president', 'presidential' => 10,
            'governor' => 20,
            'senator' => 30,
            'women rep', 'woman rep', 'women representative', 'woman representative' => 40,
            'mp', 'member of parliament' => 50,
            'mca', 'member of county assembly' => 60,
            default => 999,
        };
    }
    private function usesCountyLanding($position): bool
    {
        return filled($position) && ! $this->isPresidentialPosition($position);
    }

    private function isPresidentialPosition($position): bool
    {
        if (blank($position)) {
            return false;
        }

        $position = trim((string) $position);

        if (! is_numeric($position)) {
            $positionKey = strtolower(str_replace(['_', ' '], '-', $position));

            return in_array($positionKey, ['president', 'presidential'], true);
        }

        $matchedPosition = $this->candidateRepository->allPositions()
            ->firstWhere('id', (int) $position);

        if (! $matchedPosition) {
            return false;
        }

        $name = strtolower(trim($matchedPosition->name));

        return $name === 'president' || str_contains($name, 'president');
    }

    private function isMpPosition($position): bool
    {
        return $this->positionMatches($position, ['mp', 'member-of-parliament'], ['mp', 'member of parliament']);
    }

    private function isMcaPosition($position): bool
    {
        return $this->positionMatches($position, ['mca', 'member-of-county-assembly'], ['mca', 'member of county assembly']);
    }

    private function positionMatches($position, array $keys, array $names): bool
    {
        if (blank($position)) {
            return false;
        }

        $position = trim((string) $position);

        if (! is_numeric($position)) {
            $positionKey = strtolower(str_replace(['_', ' '], '-', $position));

            return in_array($positionKey, $keys, true);
        }

        $matchedPosition = $this->candidateRepository->allPositions()
            ->firstWhere('id', (int) $position);

        if (! $matchedPosition) {
            return false;
        }

        $name = strtolower(trim($matchedPosition->name));

        foreach ($names as $needle) {
            if ($name === $needle || str_contains($name, $needle)) {
                return true;
            }
        }

        return false;
    }
    private function usesCountyAspirantGroups($position): bool
    {
        if (blank($position)) {
            return false;
        }

        $position = trim((string) $position);

        if (! is_numeric($position)) {
            $positionKey = strtolower(str_replace(['_', ' '], '-', $position));

            return in_array($positionKey, [
                'governor',
                'senator',
                'women-rep',
                'woman-rep',
                'women-representative',
                'woman-representative',
            ], true);
        }

        $matchedPosition = $this->candidateRepository->allPositions()
            ->firstWhere('id', (int) $position);

        if (! $matchedPosition) {
            return false;
        }

        $name = strtolower(trim($matchedPosition->name));

        return $name === 'governor'
            || $name === 'senator'
            || str_contains($name, 'women rep')
            || str_contains($name, 'woman rep')
            || str_contains($name, 'women representative')
            || str_contains($name, 'woman representative');
    }

    private function aspirantSeo(array $filters): array
    {
        $page = $this->settingService->getFrontendPage('aspirants');
        $content = $page['content'];
        $tokens = $this->aspirantSeoTokens($filters);

        $heading = $this->replaceSeoTokens($content['hero_title'] ?? '', $tokens);
        $description = $this->replaceSeoTokens($content['excerpt'] ?? '', $tokens);
        $metaTitle = $this->replaceSeoTokens($content['meta_title'] ?? '', $tokens);
        $metaDescription = $this->replaceSeoTokens($content['meta_description'] ?? '', $tokens);

        return [
            'heading' => $heading ?: $tokens['region'] . ' ' . $tokens['position'] . ' Aspirants',
            'description' => $description ?: 'Meet the candidates and aspirants seeking to represent ' . $tokens['region'] . '.',
            'meta_title' => $metaTitle ?: $tokens['region'] . ' ' . $tokens['position'] . ' Candidates and Aspirants ' . $tokens['year'] . ' Kenya Elections',
            'meta_description' => $metaDescription ?: 'Find ' . $tokens['region'] . ' ' . $tokens['position'] . ' candidates and aspirants for the ' . $tokens['year'] . ' Kenya elections.',
        ];
    }

    private function aspirantSeoTokens(array $filters): array
    {
        $region = $this->seoRegionLabel($filters);
        $position = $this->seoPositionLabel($filters['position'] ?? null);

        return [
            'region' => $region,
            'area' => $region,
            'position' => $position,
            'year' => '2027',
        ];
    }

    private function replaceSeoTokens(string $template, array $tokens): string
    {
        if ($template === '') {
            return '';
        }

        return trim(strtr($template, [
            '{region}' => $tokens['region'],
            '{area}' => $tokens['area'],
            '{position}' => $tokens['position'],
            '{year}' => $tokens['year'],
        ]));
    }

    private function seoRegionLabel(array $filters): string
    {
        if (! empty($filters['ward'])) {
            return $this->modelName(Ward::class, $filters['ward']) ?: trim((string) $filters['ward']);
        }

        if (! empty($filters['constituency'])) {
            $name = $this->modelName(Constituency::class, $filters['constituency']) ?: trim((string) $filters['constituency']);
            return Str::contains(Str::lower($name), 'constituency') ? $name : $name . ' Constituency';
        }

        if (! empty($filters['county'])) {
            $name = $this->modelName(County::class, $filters['county']) ?: trim((string) $filters['county']);
            return Str::contains(Str::lower($name), 'county') ? $name : $name . ' County';
        }

        if (! empty($filters['bloc'])) {
            return $this->modelName(Bloc::class, $filters['bloc']) ?: 'Selected Region';
        }

        if (! empty($filters['country'])) {
            return trim((string) $filters['country']);
        }

        return 'Kenya';
    }

    private function modelName(string $modelClass, $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $query = $modelClass::query();

        if (is_numeric($value)) {
            return $query->whereKey((int) $value)->value('name');
        }

        return $query->where('name', $value)->value('name');
    }

    private function seoPositionLabel($position): string
    {
        if (blank($position)) {
            return 'All';
        }

        $positionName = trim((string) $position);
        if (is_numeric($position)) {
            $matchedPosition = $this->candidateRepository->allPositions()
                ->firstWhere('id', (int) $position);
            $positionName = trim((string) ($matchedPosition->name ?? $positionName));
        }

        $key = strtolower(str_replace(['_', ' '], '-', $positionName));

        return match (true) {
            in_array($key, ['president', 'presidential'], true) || str_contains($key, 'president') => 'Presidential',
            str_contains($key, 'governor') => 'Gubernatorial',
            str_contains($key, 'senator') => 'Senatorial',
            str_contains($key, 'women-rep'), str_contains($key, 'woman-rep'), str_contains($key, 'representative') => 'Women Representative',
            $key === 'mp' || str_contains($key, 'member-of-parliament') => 'Parliamentary',
            $key === 'mca' || str_contains($key, 'county-assembly') => 'MCA',
            default => Str::headline(str_replace('-', ' ', $key)),
        };
    }
    public function getPublicShow(Candidate $candidate): Candidate
    {
        return $this->candidateRepository->loadPublicShow($candidate);
    }

    public function publishedArticlesFor(Candidate $candidate, int $limit = 10): Collection
    {
        return $this->candidateRepository->publishedArticlesFor((int) $candidate->id, $limit);
    }

    public function isPubliclyVisible(Candidate $candidate): bool
    {
        return ! Schema::hasColumn('candidates', 'approval_status')
            || $candidate->approval_status === 'approved';
    }

    public function hasStaleSlug(Candidate $candidate, ?string $requestedSlug): bool
    {
        return filled($candidate->slug) && $requestedSlug !== $candidate->slug;
    }

    /**
     * @return array{imported:int,linked:int,errors:array<int,string>}
     */
    /**
     * @deprecated use importCandidatesFromFile(), which also reads Excel files
     */
    public function importCandidatesFromCsv(string $path): array
    {
        return $this->importCandidatesFromFile($path);
    }

    /**
     * Import aspirants from an Excel (.xlsx) or CSV file. Pictures placed on
     * a row of an Excel file become that aspirant's profile picture.
     *
     * @return array{imported:int, linked:int, duplicates:int, errors:array<int, string>, notes:array<int, string>}
     */
    public function importCandidatesFromFile(string $path): array
    {
        try {
            $sheet = SpreadsheetReader::open($path);
            $rows = $sheet->rows();
            $images = $sheet->images();
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        $header = null;
        foreach ($rows as $headerRow) {
            if (count(array_filter($headerRow, fn ($v) => trim((string) $v) !== '')) > 0) {
                $header = [];
                foreach ($headerRow as $i => $label) {
                    $header[$i] = Str::slug(trim((string) $label), '_');
                }
                $rows->next();
                break;
            }
        }

        if ($header === null) {
            throw ValidationException::withMessages([
                'file' => 'File is empty.',
            ]);
        }

        $positions = Position::query()
            ->get()
            ->keyBy(fn (Position $p) => Str::lower(trim($p->name)));

        $parties = collect();
        foreach (PoliticalParty::all() as $party) {
            $parties[Str::lower(trim($party->name))] = $party;
            if ($party->abbreviation) {
                $parties[Str::lower(trim($party->abbreviation))] = $party;
            }
        }

        $imported = 0;
        $linked = 0;
        $duplicates = 0;
        $errors = [];
        $notes = [];

        for (; $rows->valid(); $rows->next()) {
            $rowNumber = $rows->key();
            $data = $rows->current();

            if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($header as $i => $key) {
                $row[$key] = isset($data[$i]) ? trim((string) $data[$i]) : '';
            }

            $name = $row['name'] ?? '';
            $positionLabel = $row['position'] ?? '';
            $positionName = Str::lower($positionLabel);

            if ($name === '') {
                $errors[] = "Row {$rowNumber}: name is required.";
                continue;
            }

            if ($positionName === '' || ! isset($positions[$positionName])) {
                $accepted = $positions->map(fn (Position $p) => $p->name)->sort()->take(12)->join(', ');
                $errors[] = $positionLabel === ''
                    ? "Row {$rowNumber}: the position is missing. Use one of: {$accepted}."
                    : "Row {$rowNumber}: unknown position \"{$positionLabel}\". Use one of: {$accepted} (or add it under Positions).";
                continue;
            }

            $position = $positions[$positionName];
            $partyId = null;
            $partyRaw = $row['political_party'] ?? '';
            if ($partyRaw !== '') {
                $partyKey = Str::lower($partyRaw);
                if (! isset($parties[$partyKey])) {
                    $errors[] = "Row {$rowNumber}: unknown political party \"{$partyRaw}\". Use a name or abbreviation from the template's Parties sheet, or leave it blank.";
                    continue;
                }
                $partyId = $parties[$partyKey]->id;
            }

            $county = ($row['county'] ?? '') !== '' ? $row['county'] : null;
            $constituency = ($row['constituency'] ?? '') !== '' ? $row['constituency'] : null;
            $ward = ($row['ward'] ?? '') !== '' ? $row['ward'] : null;

            ['county' => $needsCounty, 'constituency' => $needsConstituency, 'ward' => $needsWard] = self::importLocationNeeds($positionName);

            if ($needsCounty && ! $county) {
                $errors[] = "Row {$rowNumber}: county is required for this position.";
                continue;
            }
            if ($needsConstituency && ! $constituency) {
                $errors[] = "Row {$rowNumber}: constituency is required for this position.";
                continue;
            }
            if ($needsWard && ! $ward) {
                $errors[] = "Row {$rowNumber}: ward is required for this position.";
                continue;
            }

            $picture = null;

            try {
                $picture = $this->storeImportedPicture($images[$rowNumber] ?? [], $header);

                // No picture on the row: a photo link, as typed or as our own export writes it.
                $photoUrl = trim((string) (($row['photo_url'] ?? '') !== '' ? $row['photo_url'] : ($row['profile_picture_url'] ?? '')));
                if (! $picture && $photoUrl !== '') {
                    ['path' => $picture, 'problem' => $problem] = $this->importedPictureFromUrl($photoUrl);
                    if ($problem) {
                        $notes[] = "Row {$rowNumber}: {$problem} Imported without a photo.";
                    }
                }

                $result = $this->createImportedCandidate(array_filter([
                    'profile_picture' => $picture,
                ]) + [
                    'name' => $name,
                    'nick_name' => ($row['nick_name'] ?? '') !== '' ? $row['nick_name'] : null,
                    'phone' => $this->importedPhone($row['phone'] ?? ''),
                    'email' => ($row['email'] ?? '') !== '' ? $row['email'] : null,
                    'political_party_id' => $partyId,
                    'position_id' => $position->id,
                    'county' => $county,
                    'constituency' => $constituency,
                    'ward' => $ward,
                    'about' => ($row['about'] ?? '') !== '' ? $row['about'] : null,
                    'approval_status' => 'pending',
                    'is_imported' => true,
                    'import_status' => 'pending',
                ]);

                $imported++;
                if ($result['linked']) {
                    $linked++;
                }
                if ($this->sharesNameWithAnother($result['candidate'])) {
                    $duplicates++;
                }
            } catch (\Throwable $e) {
                if ($picture) {
                    Storage::disk('public')->delete($picture);
                }
                $errors[] = "Row {$rowNumber}: " . $e->getMessage();
            }
        }

        return compact('imported', 'linked', 'duplicates', 'errors', 'notes');
    }

    /**
     * Which location columns an imported row must fill for a position.
     *
     * @return array{county:bool, constituency:bool, ward:bool}
     */
    public static function importLocationNeeds(string $positionName): array
    {
        $pos = Str::lower(trim($positionName));
        $ward = str_contains($pos, 'mca') || str_contains($pos, 'county assembly');
        $constituency = $ward || str_contains($pos, 'mp') || str_contains($pos, 'member of parliament');
        $county = $constituency
            || str_contains($pos, 'governor')
            || str_contains($pos, 'senator')
            || str_contains($pos, 'women representative');

        return ['county' => $county, 'constituency' => $constituency, 'ward' => $ward];
    }

    /**
     * Another live aspirant (earlier, or an earlier row of the same file) has
     * the same name: the pair shows on the Duplicates page.
     */
    private function sharesNameWithAnother(Candidate $candidate): bool
    {
        return filled($candidate->name_key) && Candidate::query()
            ->where('name_key', $candidate->name_key)
            ->whereKeyNot($candidate->id)
            ->where(fn ($q) => $q->whereNull('import_status')->orWhere('import_status', '!=', 'discarded'))
            ->exists();
    }

    /**
     * Excel turns 0712345678 into the number 712345678; put the zero back.
     */
    private function importedPhone(string $phone): ?string
    {
        $phone = trim($phone);
        if ($phone === '') {
            return null;
        }

        return preg_match('/^[17]\d{8}$/', $phone) ? '0'.$phone : $phone;
    }

    /**
     * Save the picture placed on an imported row, preferring one in the
     * photo / profile picture column.
     *
     * @param  array<int, array{column:int, bytes:string, extension:string}>  $pictures
     * @param  array<int, string>  $header
     */
    private function storeImportedPicture(array $pictures, array $header): ?string
    {
        if ($pictures === []) {
            return null;
        }

        $photoColumns = array_keys(array_filter($header, fn ($key) => in_array($key, ['photo', 'profile_picture', 'picture', 'image'], true)));
        usort($pictures, fn ($a, $b) => (int) ! in_array($a['column'], $photoColumns, true) <=> (int) ! in_array($b['column'], $photoColumns, true));

        foreach ($pictures as $picture) {
            if ($path = $this->saveImportedPictureBytes($picture['bytes'])) {
                return $path;
            }
        }

        return null;
    }

    private const IMPORT_PHOTO_MAX_BYTES = 5 * 1024 * 1024;

    /** Store picture bytes as a new profile photo, if they are a real image. */
    private function saveImportedPictureBytes(string $bytes): ?string
    {
        if ($bytes === '' || strlen($bytes) > self::IMPORT_PHOTO_MAX_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($bytes);
        $extension = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
            default => null,
        };

        if (! $extension) {
            return null;
        }

        $path = 'candidates/'.Str::uuid()->toString().'.'.$extension;
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    /**
     * A photo given as a link. A link to this site's own storage (as our
     * export writes it) is copied directly; any other https/http link is
     * downloaded, but only from a public address, without redirects, within
     * 10 seconds and 5 MB, and only if it is an image.
     *
     * @return array{path: ?string, problem: ?string}
     */
    private function importedPictureFromUrl(string $url): array
    {
        $public = Storage::disk('public');
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        $ownHosts = array_filter([strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)), 'localhost', '127.0.0.1']);

        // Our own file: "candidates/x.jpg" or ".../storage/candidates/x.jpg" on this site.
        $local = null;
        if ($host === '' && ! str_contains($url, '://')) {
            $local = ltrim(Str::after($path, '/storage/'), '/');
        } elseif (in_array($host, $ownHosts, true) && str_contains($path, '/storage/')) {
            $local = ltrim(Str::after($path, '/storage/'), '/');
        }
        if ($local !== null) {
            $local = rawurldecode($local);
            if ($local !== '' && ! str_contains($local, '..') && $public->exists($local)) {
                $copy = $this->saveImportedPictureBytes((string) $public->get($local));

                return $copy ? ['path' => $copy, 'problem' => null] : ['path' => null, 'problem' => 'the photo file on this site is not an image.'];
            }

            return ['path' => null, 'problem' => 'the photo file on this site was not found.'];
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return ['path' => null, 'problem' => 'the photo link is not a web address.'];
        }

        // Only public addresses: never the server itself or the private network.
        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if ($addresses === [] || collect($addresses)->contains(fn ($ip) => ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))) {
            return ['path' => null, 'problem' => 'the photo link does not point to a public website.'];
        }
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(10)
                ->connectTimeout(5)
                ->withHeaders(['User-Agent' => 'MyLeaderKenya-Import/1.0', 'Accept' => 'image/*'])
                ->withOptions([
                    'allow_redirects' => false,
                    // Connect to the address checked above, not a second lookup.
                    'curl' => [CURLOPT_RESOLVE => [$host.':'.$port.':'.$addresses[0]]],
                    'on_headers' => function ($response) {
                        if ((int) $response->getHeaderLine('Content-Length') > self::IMPORT_PHOTO_MAX_BYTES) {
                            throw new \RuntimeException('too large');
                        }
                    },
                ])
                ->get($url);
        } catch (\Throwable) {
            return ['path' => null, 'problem' => 'the photo link could not be downloaded.'];
        }

        if (! $response->successful()) {
            return ['path' => null, 'problem' => 'the photo link answered '.$response->status().'.'];
        }

        $saved = $this->saveImportedPictureBytes($response->body());

        return $saved ? ['path' => $saved, 'problem' => null] : ['path' => null, 'problem' => 'the photo link is not an image up to 5 MB.'];
    }

    /**
     * Create an imported aspirant without the normal "duplicate exists" rejection.
     * If a same-name profile exists, link to it.
     *
     * @return array{candidate: Candidate, linked: bool}
     */
    public function createImportedCandidate(array $data): array
    {
        $picture = $data['profile_picture'] ?? null;
        $data = $this->normalizeCandidateData($data);
        if (is_string($picture) && $picture !== '') {
            $data['profile_picture'] = $picture;
        }

        $name = Str::lower(trim((string) ($data['name'] ?? '')));

        // Prefer a non-imported live profile when linking
        $existing = Candidate::query()
            ->whereRaw('LOWER(name) = ?', [$name])
            ->where(function ($q) {
                $q->whereNull('import_status')
                    ->orWhere('import_status', '!=', 'discarded');
            })
            ->orderByRaw('CASE WHEN COALESCE(is_imported, 0) = 0 THEN 0 ELSE 1 END')
            ->orderBy('id')
            ->first();

        if (Schema::hasColumn('candidates', 'linked_candidate_id')) {
            $data['linked_candidate_id'] = $existing?->id;
        }

        if (Schema::hasColumn('candidates', 'is_imported')) {
            $data['is_imported'] = true;
        }

        if (Schema::hasColumn('candidates', 'import_status')) {
            $data['import_status'] = 'pending';
        }

        if (Schema::hasColumn('candidates', 'approval_status')) {
            $data['approval_status'] = $data['approval_status'] ?? 'pending';
        }

        // Do NOT call findPotentialDuplicate — import is reviewable on purpose
        $candidate = $this->candidateRepository->create($data);

        return [
            'candidate' => $candidate,
            'linked' => $existing !== null,
        ];
    }

    public function publishImportedCandidate(Candidate $candidate): Candidate
    {
        if (! ($candidate->is_imported ?? false) || ($candidate->import_status ?? null) !== 'pending') {
            throw ValidationException::withMessages([
                'candidate' => 'Only pending imported aspirants can be published.',
            ]);
        }

        $payload = [
            'import_status' => 'published',
            'approval_status' => 'approved',
        ];

        // Only keep columns that exist
        if (! Schema::hasColumn('candidates', 'import_status')) {
            unset($payload['import_status']);
        }
        if (! Schema::hasColumn('candidates', 'approval_status')) {
            unset($payload['approval_status']);
        }

        $this->candidateRepository->update($candidate, $payload);

        return $candidate->refresh();
    }

    public function discardImportedCandidate(Candidate $candidate): Candidate
    {
        if (! ($candidate->is_imported ?? false)) {
            throw ValidationException::withMessages([
                'candidate' => 'Only imported aspirants can be discarded.',
            ]);
        }

        $payload = [
            'import_status' => 'discarded',
            'approval_status' => 'rejected',
        ];

        if (! Schema::hasColumn('candidates', 'import_status')) {
            unset($payload['import_status']);
        }
        if (! Schema::hasColumn('candidates', 'approval_status')) {
            unset($payload['approval_status']);
        }

        $this->candidateRepository->update($candidate, $payload);

        return $candidate->refresh();
    }

    /**
     * Write the aspirants matching the admin filters to an Excel workbook on
     * the local disk, with each profile picture placed in the Photo column.
     *
     * @return array{path:string,count:int}
     */
    public function exportCandidatesToXlsx(array $filters, string $downloadName, bool $includeImages = true, ?callable $shouldStop = null): array
    {
        $columns = [
            ['header' => 'ID', 'width' => 8],
            ['header' => 'Name', 'width' => 28],
            ['header' => 'Nick Name', 'width' => 16],
            ['header' => 'Phone', 'width' => 16, 'text' => true],
            ['header' => 'Email', 'width' => 28],
            ['header' => 'Political Party', 'width' => 26],
            ['header' => 'Position', 'width' => 22],
            ['header' => 'County', 'width' => 16],
            ['header' => 'Constituency', 'width' => 18],
            ['header' => 'Ward', 'width' => 18],
            ['header' => 'About', 'width' => 40],
            ['header' => 'Featured', 'width' => 10],
            ['header' => 'Approval Status', 'width' => 15],
            ['header' => 'Is Imported', 'width' => 12],
            ['header' => 'Import Status', 'width' => 14],
            ['header' => 'Added By', 'width' => 22],
            ['header' => 'Added At', 'width' => 18],
            ['header' => 'Is Claimed', 'width' => 11],
            ['header' => 'Claimed By', 'width' => 22],
            ['header' => 'Claimed By Email', 'width' => 28],
            ['header' => 'Claimed At', 'width' => 18],
            ['header' => 'Profile Picture URL', 'width' => 40],
            ['header' => 'Created At', 'width' => 18],
        ];

        $disk = Storage::disk('local');
        $relativePath = 'exports/'.Str::slug(pathinfo($downloadName, PATHINFO_FILENAME)).'-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(8)).'.xlsx';
        $disk->makeDirectory('exports');

        if ($includeImages) {
            array_unshift($columns, ['header' => 'Photo', 'width' => 12]);
        }

        $writer = new XlsxWriter($disk->path($relativePath), 'Aspirants');
        if ($includeImages) {
            $writer->cacheThumbnailsIn($disk->path('exports/thumbnails'));
        }
        $writer->setColumns($columns);
        // Asking whether to stop costs a query: ask on the first row, then at most every two seconds.
        $nextStopCheck = 0.0;
        $publicDisk = Storage::disk('public');
        $time = fn ($value) => $value?->timezone('Africa/Nairobi')->format('Y-m-d H:i') ?? '';

        $this->candidateRepository->exportQuery($filters)
            ->with([
                'position:id,name',
                'politicalParty:id,name',
                'user:id,name,email',
                'creatorAudit.user',
                'claimRequests' => fn ($q) => $q->where('relationship', 'aspirant')->where('status', 'approved')->with('user:id,name,email'),
            ])
            ->chunkById(300, function ($candidates) use ($writer, $publicDisk, $time, $includeImages, $shouldStop, &$nextStopCheck): void {
                foreach ($candidates as $candidate) {
                    if ($shouldStop && microtime(true) >= $nextStopCheck) {
                        if ($shouldStop()) {
                            throw new ExportCancelled('The export was stopped.');
                        }
                        $nextStopCheck = microtime(true) + 2;
                    }

                    $approvedClaim = $candidate->claimRequests->sortBy('reviewed_at')->first();
                    $claimer = $candidate->user ?? $approvedClaim?->user;
                    $isClaimed = $candidate->user_id || $candidate->claimed_at || $approvedClaim;
                    $audit = $candidate->creatorAudit;

                    $picture = trim((string) $candidate->profile_picture);
                    $isLocalPicture = $picture !== '' && ! Str::startsWith($picture, ['http://', 'https://', '//']);
                    $picturePath = $includeImages && $isLocalPicture && $publicDisk->exists($picture) ? $publicDisk->path($picture) : null;
                    $pictureUrl = $picture === '' ? '' : ($isLocalPicture ? $publicDisk->url($picture) : $picture);

                    $row = [
                        $candidate->id,
                        $candidate->name,
                        $candidate->nick_name ?? '',
                        $candidate->phone ?? '',
                        $candidate->email ?? '',
                        $candidate->politicalParty?->name ?? '',
                        $candidate->position?->name ?? '',
                        $candidate->county ?? '',
                        $candidate->constituency ?? '',
                        $candidate->ward ?? '',
                        $candidate->about ?? '',
                        $candidate->featured ? 'Yes' : 'No',
                        $candidate->approval_status ?? '',
                        $candidate->is_imported ? 'Yes' : 'No',
                        $candidate->import_status ?? '',
                        $audit ? ($audit->user?->name ?? 'System') : '',
                        $time($audit?->created_at),
                        $isClaimed ? 'Yes' : 'No',
                        $isClaimed ? ($claimer?->name ?? $approvedClaim?->name ?? '') : '',
                        $isClaimed ? ($claimer?->email ?? $approvedClaim?->email ?? '') : '',
                        $isClaimed ? $time($candidate->claimed_at ?? $approvedClaim?->reviewed_at) : '',
                        $pictureUrl,
                        $time($candidate->created_at),
                    ];

                    if ($includeImages) {
                        array_unshift($row, null);
                    }

                    $writer->addRow($row, $picturePath ? [0 => $picturePath] : []);
                }
            });

        $count = $writer->rowCount();
        $writer->close();

        return ['path' => $relativePath, 'count' => $count];
    }
}
