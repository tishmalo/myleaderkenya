<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VideoRequest;
use App\Models\PoliticalParty;
use App\Models\Video;
use App\Services\Admin\VideoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VideoController extends Controller
{
    public function __construct(private VideoService $videos) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:draft,published'],
            'political_party_id' => ['nullable', 'integer'],
        ]);

        return view('videos.index', [
            'videos' => $this->videos->paginateForAdmin($filters),
            'politicalParties' => PoliticalParty::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('videos.create', $this->videos->formData());
    }

    public function store(VideoRequest $request): RedirectResponse
    {
        $this->videos->create($request->validated(), $request->user(), $request->file('video_file'), $request->file('thumbnail'));

        return redirect()->route('videos.index')->with('success', 'Video added.');
    }

    public function edit(Video $video): View
    {
        return view('videos.edit', $this->videos->formData($video));
    }

    public function update(VideoRequest $request, Video $video): RedirectResponse
    {
        $this->videos->update($video, $request->validated(), $request->file('video_file'), $request->file('thumbnail'));

        return redirect()->route('videos.index')->with('success', 'Video updated.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        $this->videos->delete($video);

        return redirect()->route('videos.index')->with('success', 'Video deleted.');
    }
}
