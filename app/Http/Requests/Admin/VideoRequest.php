<?php

namespace App\Http\Requests\Admin;

use App\Models\Video;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $video = $this->route('video');
        // An edit keeps its stored file unless a new one is chosen.
        $hasStoredFile = $video instanceof Video && $video->isUpload() && filled($video->file_path);
        $maxKb = max(1, (int) config('videos.max_upload_mb')) * 1024;

        return [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'source_type' => ['required', Rule::in([Video::SOURCE_UPLOAD, Video::SOURCE_LINK])],
            'video_file' => [
                Rule::requiredIf(fn () => $this->input('source_type') === Video::SOURCE_UPLOAD && ! $hasStoredFile),
                'nullable', 'file', 'mimetypes:video/mp4,video/webm,video/ogg,video/quicktime,video/x-m4v', 'max:'.$maxKb,
            ],
            'url' => ['required_if:source_type,'.Video::SOURCE_LINK, 'nullable', 'url', 'max:500'],
            'thumbnail' => ['nullable', 'image', 'max:4096'],
            'remove_thumbnail' => ['nullable', 'boolean'],
            'recorded_on' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()],
            'status' => ['required', Rule::in([Video::STATUS_DRAFT, Video::STATUS_PUBLISHED])],
            'candidates' => ['nullable', 'array', 'max:50'],
            'candidates.*' => ['integer', 'distinct', 'exists:candidates,id'],
            'political_parties' => ['nullable', 'array', 'max:30'],
            'political_parties.*' => ['integer', 'distinct', 'exists:political_parties,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'video_file.required' => 'Choose a video file to upload.',
            'video_file.max' => 'The video is larger than the '.config('videos.max_upload_mb').' MB upload limit.',
            'url.required_if' => 'Paste the video link.',
            'recorded_on.before_or_equal' => 'The video date cannot be in the future.',
        ];
    }
}
