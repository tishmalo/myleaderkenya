<?php

namespace App\Services\Admin;

use App\Contracts\Repositories\Admin\VideoRepositoryInterface;
use App\Models\PoliticalParty;
use App\Models\User;
use App\Models\Video;
use App\Support\VideoSource;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VideoService
{
    private const DISK = 'public';

    public function __construct(private VideoRepositoryInterface $videos) {}

    public function paginateForAdmin(array $filters): LengthAwarePaginator
    {
        return $this->videos->paginateForAdmin($filters);
    }

    public function formData(?Video $video = null): array
    {
        $video?->loadMissing(['candidates:id,name,nick_name', 'politicalParties:id']);

        return [
            'video' => $video,
            'politicalParties' => PoliticalParty::query()->orderBy('name')->get(['id', 'name', 'abbreviation']),
            'selectedCandidates' => $video
                ? $video->candidates->map(fn ($candidate) => ['value' => $candidate->id, 'label' => $candidate->name])->values()->all()
                : [],
            'maxUploadMb' => (int) config('videos.max_upload_mb'),
        ];
    }

    public function create(array $data, User $author, ?UploadedFile $file, ?UploadedFile $thumbnail): Video
    {
        return DB::transaction(function () use ($data, $author, $file, $thumbnail): Video {
            $video = $this->videos->create($this->attributes($data, null, $file, $thumbnail) + [
                'slug' => $this->uniqueSlug($data['title']),
                'created_by' => $author->id,
            ]);

            $this->videos->syncTags($video, $data['candidates'] ?? [], $data['political_parties'] ?? []);

            return $video;
        });
    }

    public function update(Video $video, array $data, ?UploadedFile $file, ?UploadedFile $thumbnail): Video
    {
        $oldFile = $video->file_path;
        $oldThumbnail = $video->thumbnail_path;

        DB::transaction(function () use ($video, $data, $file, $thumbnail): void {
            $this->videos->update($video, $this->attributes($data, $video, $file, $thumbnail));
            $this->videos->syncTags($video, $data['candidates'] ?? [], $data['political_parties'] ?? []);
        });

        // Files are only removed once the record no longer points at them.
        $this->deleteIfReplaced($oldFile, $video->file_path);
        $this->deleteIfReplaced($oldThumbnail, $video->thumbnail_path);

        return $video;
    }

    public function delete(Video $video): void
    {
        $paths = array_filter([$video->file_path, $video->thumbnail_path]);

        $this->videos->delete($video);

        Storage::disk(self::DISK)->delete($paths);
    }

    private function attributes(array $data, ?Video $video, ?UploadedFile $file, ?UploadedFile $thumbnail): array
    {
        $attributes = [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'source_type' => $data['source_type'],
            'recorded_on' => $data['recorded_on'],
            'status' => $data['status'],
        ];

        if ($data['status'] === Video::STATUS_PUBLISHED && ! $video?->published_at) {
            $attributes['published_at'] = now();
        }

        if ($data['source_type'] === Video::SOURCE_UPLOAD) {
            $attributes += ['url' => null, 'provider' => null, 'embed_id' => null];

            if ($file) {
                $attributes['file_path'] = $file->store('videos', self::DISK);
                $attributes['file_mime'] = $file->getMimeType();
            }
        } else {
            $source = VideoSource::parse($data['url']);
            $attributes += [
                'url' => trim($data['url']),
                'provider' => $source['provider'],
                'embed_id' => $source['embed_id'],
                // A link replaces any file uploaded before.
                'file_path' => null,
                'file_mime' => null,
            ];
        }

        if ($thumbnail) {
            $attributes['thumbnail_path'] = $thumbnail->store('videos/thumbnails', self::DISK);
        } elseif (! empty($data['remove_thumbnail'])) {
            $attributes['thumbnail_path'] = null;
        }

        return $attributes;
    }

    private function deleteIfReplaced(?string $old, ?string $current): void
    {
        if ($old && $old !== $current) {
            Storage::disk(self::DISK)->delete($old);
        }
    }

    /**
     * A slug that is never only digits, so /videos/2026 stays the year page.
     */
    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'video';

        if (ctype_digit($base)) {
            $base .= '-video';
        }

        $base = Str::limit($base, 180, '');
        $slug = $base;
        $suffix = 2;

        while ($this->videos->slugExists($slug)) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
