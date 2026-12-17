<?php

namespace App\Contracts\Repositories\Admin;

use App\Models\Candidate;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface CandidateRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator;

    public function publishedArticlesFor(int $candidateId, int $limit): Collection;

    public function exportQuery(array $filters = []): Builder;

    /**
     * @return array{counties: Collection, constituencies: Collection, wards: Collection}
     */
    public function locationFilterOptions(?string $county, ?string $constituency): array;

    public function find(int $id): ?Candidate;

    /** The aspirants among $ids that are not approved yet. */
    public function unapprovedAmong(array $ids): Collection;

    public function findPotentialDuplicate(array $data): ?Candidate;

    public function create(array $data): Candidate;

    public function update(Candidate $candidate, array $data): bool;

    public function delete(Candidate $candidate): bool;

    public function allPositions(): Collection;

    public function allPoliticalParties(): Collection;

    public function allCounties(): Collection;

    public function allCountries(): Collection;

    public function allConstituencies(?string $county = null): Collection;

    public function allWards(?string $constituency = null): Collection;

    public function filterPublic(array $filters, int $perPage = 30): LengthAwarePaginator;

    /**
     * Approved aspirants for the poll bulk picker, filtered by position and
     * location. The exact-match fields mirror how candidates store their area
     * (free-text county/constituency/ward).
     *
     * @param  array{filters}  $filters
     */
    public function forPicker(array $filters, int $limit = 500): Collection;

    public function publicPositionGroups(array $filters, int $perPage = 20): Collection;

    public function paginateApprovedForApi(array $filters, int $perPage = 12): LengthAwarePaginator;
    public function publicCountyGroups(array $filters, int $limit = 5, bool $includeEmpty = false, bool $withCandidates = true): Collection;

    public function publicAlternativeCountyGroups(array $filters, string $currentCounty): Collection;

    public function publicConstituencyGroups(array $filters, int $limit = 5, bool $includeEmpty = false, bool $withCandidates = true): Collection;

    public function publicWardGroups(array $filters, int $limit = 5, bool $includeEmpty = false, bool $withCandidates = true): Collection;

    public function loadPublicShow(Candidate $candidate): Candidate;

    public function loadForEdit(Candidate $candidate): Candidate;

    public function searchOptions(string $term, int $limit = 20): Collection;

    public function storeClaimToken(Candidate $candidate, string $tokenHash, CarbonInterface $expiresAt): void;
}

