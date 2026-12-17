@extends('layouts.app')

@section('page_title', 'Edit Candidate')

@section('content')
<div class="max-w-4xl mx-auto">
    @if(session('success'))
        <div class="fixed right-5 top-24 z-[10050] flex max-w-md items-start gap-3 rounded-2xl border border-emerald-500/35 bg-emerald-950/95 px-5 py-4 text-emerald-100 shadow-2xl backdrop-blur transition duration-300" role="status" data-candidate-success-flash>
            <i class="fas fa-circle-check mt-0.5 text-emerald-400"></i>
            <span class="flex-1 font-medium">{{ session('success') }}</span>
            <button type="button" class="text-emerald-300 hover:text-white" aria-label="Dismiss success message" data-candidate-success-close><i class="fas fa-xmark"></i></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="fixed right-5 top-24 z-[10050] flex max-w-md items-start gap-3 rounded-2xl border border-amber-500/35 bg-amber-950/95 px-5 py-4 text-amber-100 shadow-2xl backdrop-blur" role="alert" data-candidate-warning-flash>
            <i class="fas fa-triangle-exclamation mt-0.5 text-amber-400"></i>
            <span class="flex-1 font-medium">{{ session('warning') }}</span>
            <button type="button" class="text-amber-300 hover:text-white" aria-label="Dismiss warning message" data-candidate-warning-close><i class="fas fa-xmark"></i></button>
        </div>
    @endif

    <div class="flex items-center justify-between mb-8">
        <h1 class="text-3xl font-semibold text-white flex items-center gap-3">
            <i class="fas fa-user-edit text-emerald-500"></i>
            Edit Candidate
        </h1>
        <a href="{{ route('candidates.index') }}" class="text-zinc-400 hover:text-white">← Back to Candidates</a>
    </div>

    <div class="bg-zinc-900 border border-zinc-800 rounded-3xl p-8">
        <form action="{{ route('candidates.update', $candidate) }}" method="POST" enctype="multipart/form-data" id="candidateForm">
            @csrf
            @method('PUT')
            <input type="hidden" name="active_tab" value="profile-basic" data-active-candidate-tab>

            <div class="mb-8 border-b border-zinc-800">
                <div class="flex flex-wrap gap-2" role="tablist" aria-label="Candidate edit sections">
                    <button type="button" data-candidate-tab-button="profile" class="candidate-tab-btn active px-5 py-3 rounded-t-2xl text-sm font-semibold border border-b-0 border-emerald-500 bg-emerald-600 text-white">
                        <i class="fas fa-user mr-2"></i> Profile
                    </button>
                    <button type="button" data-candidate-tab-button="tools" class="candidate-tab-btn px-5 py-3 rounded-t-2xl text-sm font-semibold border border-b-0 border-zinc-800 bg-zinc-950 text-zinc-400 hover:text-white">
                        <i class="fas fa-toolbox mr-2"></i> Tools
                    </button>
                    <button type="button" data-candidate-tab-button="priorities" class="candidate-tab-btn px-5 py-3 rounded-t-2xl text-sm font-semibold border border-b-0 border-zinc-800 bg-zinc-950 text-zinc-400 hover:text-white">
                        <i class="fas fa-bullseye mr-2"></i> Campaign Priorities
                    </button>
                    <button type="button" data-candidate-tab-button="donations" class="candidate-tab-btn px-5 py-3 rounded-t-2xl text-sm font-semibold border border-b-0 border-zinc-800 bg-zinc-950 text-zinc-400 hover:text-white">
                        <i class="fas fa-hand-holding-heart mr-2"></i> Donations
                        @if(($donationTotals['paid_count'] ?? 0) > 0)<span class="ml-1 rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs text-emerald-300">{{ $donationTotals['paid_count'] }}</span>@endif
                    </button>
                    <button type="button" data-candidate-tab-button="account" class="candidate-tab-btn px-5 py-3 rounded-t-2xl text-sm font-semibold border border-b-0 border-zinc-800 bg-zinc-950 text-zinc-400 hover:text-white">
                        <i class="fas fa-key mr-2"></i> Account &amp; Password
                    </button>
                    @if($candidate->parliamentMember)
                    <button type="button" data-candidate-tab-button="parliament" class="candidate-tab-btn px-5 py-3 rounded-t-2xl text-sm font-semibold border border-b-0 border-zinc-800 bg-zinc-950 text-zinc-400 hover:text-white">
                        <i class="fas fa-landmark-dome mr-2"></i> Parliamentary Data
                    </button>
                    @endif
                </div>
            </div>

            <section data-candidate-tab-panel="profile">
                <div class="mb-7 overflow-x-auto border-b border-zinc-800" role="tablist" aria-label="Candidate profile sections">
                    <div class="flex min-w-max gap-2">
                        <button type="button" data-profile-tab-button="basic" class="profile-tab-btn rounded-t-xl border border-b-0 border-emerald-500 bg-emerald-600 px-4 py-3 text-sm font-semibold text-white" aria-controls="profile-basic"><i class="fas fa-address-card mr-2"></i>Basic Information</button>
                        <button type="button" data-profile-tab-button="political" class="profile-tab-btn rounded-t-xl border border-b-0 border-zinc-800 bg-zinc-950 px-4 py-3 text-sm font-semibold text-zinc-400" aria-controls="profile-political"><i class="fas fa-landmark mr-2"></i>Political Aspirant</button>
                        <button type="button" data-profile-tab-button="social" class="profile-tab-btn rounded-t-xl border border-b-0 border-zinc-800 bg-zinc-950 px-4 py-3 text-sm font-semibold text-zinc-400" aria-controls="profile-social"><i class="fas fa-share-nodes mr-2"></i>Social Media</button>
                        <button type="button" data-profile-tab-button="media" class="profile-tab-btn rounded-t-xl border border-b-0 border-zinc-800 bg-zinc-950 px-4 py-3 text-sm font-semibold text-zinc-400" aria-controls="profile-media"><i class="fas fa-photo-film mr-2"></i>Media</button>
                        <button type="button" data-profile-tab-button="support" class="profile-tab-btn rounded-t-xl border border-b-0 border-zinc-800 bg-zinc-950 px-4 py-3 text-sm font-semibold text-zinc-400" aria-controls="profile-support"><i class="fas fa-people-group mr-2"></i>Support Groups</button>
                    </div>
                </div>

                <section id="profile-basic" data-profile-tab-panel="basic">
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm text-zinc-400">Full Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $candidate->name) }}" required class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                        </div>
                        <div>
                            <label class="mb-2 block text-sm text-zinc-400">Nick Name</label>
                            <input type="text" name="nick_name" value="{{ old('nick_name', $candidate->nick_name) }}" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                        </div>
                        <div>
                            <label class="mb-2 block text-sm text-zinc-400">Phone Number</label>
                            <input type="tel" name="phone" value="{{ old('phone', $candidate->phone) }}" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                        </div>
                        <div>
                            <label class="mb-2 block text-sm text-zinc-400">Email Address</label>
                            <input type="email" name="email" value="{{ old('email', $candidate->email) }}" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                        </div>
                    </div>
                    <div class="mt-6">
                        <label class="mb-2 block text-sm text-zinc-400">About Candidate</label>
                        <textarea name="about" rows="6" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">{{ old('about', $candidate->about) }}</textarea>
                    </div>
                </section>

                <section id="profile-political" data-profile-tab-panel="political" class="hidden">
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm text-zinc-400">Political Party</label>
                            <select name="political_party_id" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                                <option value="">No Political Party</option>
                                @foreach($politicalParties as $party)
                                    <option value="{{ $party->id }}" {{ old('political_party_id', $candidate->political_party_id) == $party->id ? 'selected' : '' }}>{{ $party->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm text-zinc-400">Position <span class="text-red-500">*</span></label>
                            <select name="position_id" id="positionSelect" required class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                                @foreach($positions as $pos)
                                    <option value="{{ $pos->id }}" {{ old('position_id', $candidate->position_id) == $pos->id ? 'selected' : '' }}>{{ $pos->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div id="jurisdictionFields" class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-3"></div>
                </section>

                <section id="profile-social" data-profile-tab-panel="social" class="hidden">
                    @include('candidates.partials.social-links', ['candidate' => $candidate])
                </section>

                <section id="profile-media" data-profile-tab-panel="media" class="hidden">
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm text-zinc-400">Profile Picture</label>
                            @if($candidate->profile_picture)
                                <img src="{{ Storage::url($candidate->profile_picture) }}" alt="Profile" class="mb-3 h-28 w-28 rounded-2xl border border-zinc-700 object-cover">
                            @endif
                            <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/webp" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                            <p class="mt-2 text-xs text-zinc-500">JPG, PNG, or WebP up to 2MB.</p>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm text-zinc-400">Cover Photo</label>
                            @if($candidate->cover_photo)
                                <img src="{{ Storage::url($candidate->cover_photo) }}" alt="Cover" class="mb-3 h-28 w-full rounded-2xl border border-zinc-700 object-cover">
                            @endif
                            <input type="file" name="cover_photo" accept="image/jpeg,image/png,image/webp" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                            <p class="mt-2 text-xs text-zinc-500">Leave blank to retain the current cover. Maximum 5MB.</p>
                        </div>
                    </div>

                    <div class="mt-8 border-t border-zinc-800 pt-7">
                        <h2 class="text-xl font-semibold text-white"><i class="fas fa-photo-film mr-2 text-emerald-500"></i>Campaign Media</h2>
                        <p class="mt-1 text-sm text-zinc-500">Add campaign videos, music, Skiza audio, and artwork for this aspirant.</p>

                        <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm text-zinc-400">Campaign Video <span class="text-xs text-zinc-500">(YouTube)</span></label>
                                <input type="url" name="campaign_video_url" value="{{ old('campaign_video_url', $candidate->campaign_video_url) }}" placeholder="https://www.youtube.com/watch?v=..." class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                                @error('campaign_video_url')<p class="mt-2 text-sm text-red-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm text-zinc-400">Campaign Song <span class="text-xs text-zinc-500">(YouTube)</span></label>
                                <input type="url" name="campaign_song_url" value="{{ old('campaign_song_url', $candidate->campaign_song_url) }}" placeholder="https://youtu.be/..." class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                                @error('campaign_song_url')<p class="mt-2 text-sm text-red-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm text-zinc-400">Campaign Skiza <span class="text-xs text-zinc-500">(Audio file)</span></label>
                                @if($candidate->campaign_skiza_audio)
                                    <audio controls preload="metadata" class="mb-3 w-full" src="{{ Storage::url($candidate->campaign_skiza_audio) }}">Your browser does not support audio playback.</audio>
                                @endif
                                <input type="file" name="campaign_skiza_audio" accept="audio/mpeg,audio/wav,audio/mp4,audio/aac,audio/ogg,.mp3,.wav,.m4a,.aac,.ogg" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                                <p class="mt-2 text-xs text-zinc-500">MP3, WAV, M4A, AAC, or OGG up to 20MB. Leave blank to retain the current audio.</p>
                                @error('campaign_skiza_audio')<p class="mt-2 text-sm text-red-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm text-zinc-400">Campaign Poster</label>
                                @if($candidate->campaign_poster)
                                    <img src="{{ Storage::url($candidate->campaign_poster) }}" alt="Campaign poster" class="mb-3 max-h-64 w-full rounded-2xl border border-zinc-700 object-contain bg-zinc-950">
                                @endif
                                <input type="file" name="campaign_poster" accept="image/jpeg,image/png,image/webp" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                                <p class="mt-2 text-xs text-zinc-500">JPG, PNG, or WebP up to 5MB. Leave blank to retain the current poster.</p>
                                @error('campaign_poster')<p class="mt-2 text-sm text-red-400">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                </section>
                <section id="profile-support" data-profile-tab-panel="support" class="hidden">
                    @include('candidates.partials.support-contacts')
                </section>
            </section>
            <section data-candidate-tab-panel="priorities" class="hidden">
                <div class="rounded-3xl border border-zinc-800 bg-zinc-950 p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div><h2 class="text-xl font-semibold text-white">Campaign manifesto priorities</h2><p class="mt-2 text-sm text-zinc-500">Aspirant submissions are read-only here. Approve or reject them from the central review queue.</p></div>
                        <a href="{{ route('campaign-priority-categories.index', ['candidate' => $candidate->name]) }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Open review queue</a>
                    </div>
                    <div class="mt-5 grid gap-3">
                        @forelse($candidate->campaignPriorities->sortBy(fn ($priority) => $priority->category?->sort_order ?? $priority->sort_order) as $priority)
                            <article class="rounded-2xl border border-zinc-800 bg-zinc-900 p-4"><div class="flex items-center gap-3"><i class="{{ $priority->category?->icon }} text-emerald-400"></i><strong class="text-white">{{ $priority->category?->name ?: 'Retired category' }}</strong><span class="rounded-full px-2 py-1 text-[10px] font-bold uppercase {{ $priority->status==='approved'?'bg-emerald-500/10 text-emerald-300':($priority->status==='rejected'?'bg-red-500/10 text-red-300':'bg-amber-500/10 text-amber-300') }}">{{ $priority->status }}</span></div><p class="mt-3 whitespace-pre-line text-sm leading-6 text-zinc-400">{{ $priority->manifesto }}</p></article>
                        @empty
                            <p class="rounded-2xl border border-dashed border-zinc-800 p-7 text-center text-zinc-500">This aspirant has not submitted campaign priorities.</p>
                        @endforelse
                    </div>
                </div>
            </section>
            <section data-candidate-tab-panel="donations" class="hidden">
                <div class="grid gap-4 md:grid-cols-4">
                    <div class="rounded-2xl border border-zinc-800 bg-zinc-950 p-5"><span class="text-xs uppercase tracking-wide text-zinc-500">Paid donations</span><strong class="mt-2 block text-2xl text-white">{{ number_format($donationTotals['paid_count'] ?? 0) }}</strong></div>
                    <div class="rounded-2xl border border-zinc-800 bg-zinc-950 p-5"><span class="text-xs uppercase tracking-wide text-zinc-500">Gross received</span><strong class="mt-2 block text-2xl text-white">KES {{ number_format($donationTotals['gross_total'] ?? 0, 2) }}</strong></div>
                    <div class="rounded-2xl border border-zinc-800 bg-zinc-950 p-5"><span class="text-xs uppercase tracking-wide text-zinc-500">Platform fees</span><strong class="mt-2 block text-2xl text-amber-300">KES {{ number_format($donationTotals['platform_fee_total'] ?? 0, 2) }}</strong></div>
                    <div class="rounded-2xl border border-zinc-800 bg-zinc-950 p-5"><span class="text-xs uppercase tracking-wide text-zinc-500">Aspirant amount</span><strong class="mt-2 block text-2xl text-emerald-300">KES {{ number_format($donationTotals['aspirant_total'] ?? 0, 2) }}</strong></div>
                </div>
                <div class="mt-6 overflow-x-auto rounded-2xl border border-zinc-800">
                    <table class="min-w-[1050px] w-full text-left text-sm">
                        <thead class="bg-zinc-950 text-xs uppercase tracking-wide text-zinc-500"><tr><th class="px-4 py-3">Supporter</th><th class="px-4 py-3">Paid</th><th class="px-4 py-3">Gross</th><th class="px-4 py-3">Platform fee</th><th class="px-4 py-3">Aspirant amount</th><th class="px-4 py-3">Reference</th><th class="px-4 py-3">Status</th></tr></thead>
                        <tbody class="divide-y divide-zinc-800">
                            @forelse($donations as $donation)
                                <tr class="text-zinc-300">
                                    <td class="px-4 py-4"><strong class="text-white">{{ $donation->supporter_name ?: $donation->user?->name ?: 'Unknown supporter' }}</strong><div class="mt-1 text-xs text-zinc-500">{{ $donation->supporter_email }}</div>@if($donation->message)<div class="mt-2 max-w-xs text-xs text-zinc-400">{{ $donation->message }}</div>@endif</td>
                                    <td class="whitespace-nowrap px-4 py-4">{{ ($donation->paid_at ?: $donation->created_at)?->timezone('Africa/Nairobi')->format('d M Y, H:i') }}</td>
                                    <td class="whitespace-nowrap px-4 py-4">{{ $donation->currency }} {{ number_format($donation->gross_amount, 2) }}</td>
                                    <td class="whitespace-nowrap px-4 py-4">{{ $donation->currency }} {{ number_format($donation->platform_fee_amount, 2) }} <span class="text-xs text-zinc-500">({{ number_format($donation->platform_fee_rate, 2) }}%)</span></td>
                                    <td class="whitespace-nowrap px-4 py-4 text-emerald-300">{{ $donation->currency }} {{ number_format($donation->aspirant_amount, 2) }}</td>
                                    <td class="px-4 py-4 text-xs text-zinc-400">{{ $donation->payment_reference ?: $donation->checkout_reference }}</td>
                                    <td class="px-4 py-4"><span class="rounded-full px-3 py-1 text-xs font-bold uppercase {{ $donation->status === 'paid' ? 'bg-emerald-500/10 text-emerald-300' : ($donation->status === 'failed' ? 'bg-red-500/10 text-red-300' : 'bg-amber-500/10 text-amber-300') }}">{{ $donation->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-5 py-12 text-center text-zinc-500">No donation records have been received for this aspirant.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            @if($candidate->parliamentMember)
            <section data-candidate-tab-panel="parliament" class="hidden">
                <div class="rounded-3xl border border-zinc-800 bg-zinc-950 p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div><h2 class="text-xl font-semibold text-white">{{ $candidate->parliamentMember->source_name }}</h2><p class="mt-2 text-sm text-zinc-400">{{ collect([$candidate->parliamentMember->house, $candidate->parliamentMember->constituency, $candidate->parliamentMember->party])->filter()->implode(' / ') }}</p></div>
                        <a href="{{ route('parliament-members.index', ['search' => $candidate->parliamentMember->source_name]) }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold">Review Parliamentary Record</a>
                    </div>
                    <div class="mt-5 grid gap-3 md:grid-cols-3"><div class="rounded-2xl bg-zinc-900 p-4"><span class="text-xs uppercase text-zinc-500">Match</span><strong class="mt-1 block text-white">{{ ucfirst($candidate->parliamentMember->match_method ?: 'Unmatched') }}</strong></div><div class="rounded-2xl bg-zinc-900 p-4"><span class="text-xs uppercase text-zinc-500">Detail</span><strong class="mt-1 block text-white">{{ ucfirst($candidate->parliamentMember->detail_status) }}</strong></div><div class="rounded-2xl bg-zinc-900 p-4"><span class="text-xs uppercase text-zinc-500">Publication</span><strong class="mt-1 block {{ $candidate->parliamentMember->is_published ? 'text-emerald-400' : 'text-amber-400' }}">{{ $candidate->parliamentMember->is_published ? 'Published' : 'Not published' }}</strong></div></div>
                </div>
            </section>
            @endif
            <section data-candidate-tab-panel="tools" class="hidden">
            @php($smsSetting = \Illuminate\Support\Facades\Schema::hasTable('candidate_sms_settings') ? $candidate->smsSetting : null)
            <div class="border border-zinc-800 rounded-3xl p-6 bg-zinc-950">
                <div class="flex items-start justify-between gap-4 mb-5">
                    <div>
                        <h2 class="text-xl font-semibold text-white flex items-center gap-2">
                            <i class="fas fa-comment-sms text-emerald-500"></i>
                            Bulk SMS Settings
                        </h2>
                        <p class="text-sm text-zinc-500 mt-1">Infobip username and password are stored encrypted and are only used by this candidate's Bulk SMS workspace.</p>
                    </div>
                    <label class="inline-flex items-center gap-3 text-sm text-zinc-300">
                        <input type="hidden" name="sms_enabled" value="0">
                        <input type="checkbox" name="sms_enabled" value="1" class="rounded border-zinc-700 bg-zinc-800 text-emerald-600" {{ old('sms_enabled', optional($smsSetting)->enabled) ? 'checked' : '' }}>
                        Enabled
                    </label>
                </div>

                <input type="hidden" name="sms_provider" value="infobip">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm text-zinc-400 mb-2">Infobip Base URL</label>
                        <input type="url" name="sms_base_url" value="{{ old('sms_base_url', optional($smsSetting)->base_url) }}" placeholder="https://xxxxx.api.infobip.com"
                               class="w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white">
                    </div>
                    <div>
                        <label class="block text-sm text-zinc-400 mb-2">Sender Name</label>
                        <input type="text" name="sms_sender_name" value="{{ old('sms_sender_name', optional($smsSetting)->sender_name) }}" placeholder="EGEMEOARDHI"
                               class="w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white">
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm text-zinc-400 mb-2">Username</label>
                        <input type="text" name="sms_username" value="{{ old('sms_username', optional($smsSetting)->username) }}" placeholder="EGEMEOARDHI"
                               class="w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white">
                    </div>
                    <div>
                        <label class="block text-sm text-zinc-400 mb-2">Password</label>
                        <input type="password" name="sms_password" value="" placeholder="{{ $smsSetting && $smsSetting->password ? 'Leave blank to keep existing password' : 'Paste candidate Infobip password' }}"
                               class="w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white">
                    </div>
                </div>
            </div>

            </section>

            <div class="mt-10 flex gap-4" data-candidate-submit-row>
                <a href="{{ route('candidates.index') }}" 
                   class="flex-1 py-4 border border-zinc-700 rounded-2xl text-center font-medium hover:bg-zinc-800">
                    Cancel
                </a>
                <button type="submit"
                        class="flex-1 bg-emerald-600 hover:bg-emerald-700 py-4 rounded-2xl font-semibold">
                    Update Candidate
                </button>
            </div>
        </form>

        <section data-candidate-tab-panel="account" class="hidden">
            @php($linkedUser = $candidate->user)
            <div class="rounded-3xl border border-zinc-800 bg-zinc-950 p-6">
                <h2 class="text-xl font-semibold text-white"><i class="fas fa-key mr-2 text-emerald-500"></i>Aspirant Login &amp; Password</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    @if($linkedUser)
                        Login account: <span class="text-zinc-300">{{ $linkedUser->name }}</span> &bull; {{ $linkedUser->email ?: 'no email address' }}
                        @if($linkedUser->must_change_password)
                            <span class="ml-2 inline-flex items-center rounded-full border border-amber-600/60 px-2 py-0.5 text-xs text-amber-300">Must change password at next login</span>
                        @endif
                    @else
                        Create a login account for this aspirant. They must choose a new password the first time they log in.
                    @endif
                </p>

                @if($credentials = session('account_credentials'))
                    <div class="mt-6 rounded-2xl border border-emerald-700/60 bg-emerald-950/40 px-5 py-4 text-sm text-emerald-100" data-account-credentials>
                        <p class="font-semibold"><i class="fas fa-circle-check mr-2"></i>Share these login details with the aspirant</p>
                        <dl class="mt-3 grid gap-2 sm:grid-cols-[140px_1fr]">
                            <dt class="text-emerald-300/80">Login page</dt><dd class="break-all">{{ route('login') }}</dd>
                            <dt class="text-emerald-300/80">Email</dt><dd class="break-all font-mono">{{ $credentials['email'] }}</dd>
                            <dt class="text-emerald-300/80">Password</dt>
                            <dd class="font-mono">{{ $credentials['password'] ?? 'The temporary password you entered' }}</dd>
                        </dl>
                        @if($credentials['password'] ?? null)
                            <p class="mt-3 text-xs text-emerald-300/80">This generated password is shown only once. Copy it now.</p>
                        @endif
                    </div>
                @endif

                @if(! $linkedUser)
                    <form method="POST" action="{{ route('candidates.account.store', $candidate) }}" class="mt-6 rounded-2xl border border-zinc-800 bg-zinc-900 p-5">
                        @csrf
                        <h3 class="text-base font-semibold text-white"><i class="fas fa-user-plus mr-2 text-emerald-500"></i>Create login account</h3>
                        <p class="mt-1 text-sm text-zinc-500">The account gets this aspirant's dashboard. Leave the password blank to generate one.</p>
                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <div class="md:col-span-2">
                                <label class="mb-2 block text-sm text-zinc-400" for="account_email">Login email</label>
                                <input type="email" id="account_email" name="account_email" required value="{{ old('account_email', $candidate->email) }}" autocomplete="off" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                                @error('account_email')<p class="mt-2 text-sm text-red-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm text-zinc-400" for="account_password">Temporary password</label>
                                <input type="password" id="account_password" name="account_password" autocomplete="new-password" placeholder="Leave blank to generate one" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                                @error('account_password')<p class="mt-2 text-sm text-red-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm text-zinc-400" for="account_password_confirmation">Confirm temporary password</label>
                                <input type="password" id="account_password_confirmation" name="account_password_confirmation" autocomplete="new-password" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                            </div>
                        </div>
                        <button type="submit" class="mt-5 w-full rounded-2xl bg-emerald-600 py-3 font-semibold text-white hover:bg-emerald-700">
                            <i class="fas fa-user-plus mr-2"></i>Create Login Account
                        </button>
                    </form>
                @else
                    <div class="mt-6 grid gap-6 lg:grid-cols-2">
                        <form method="POST" action="{{ route('candidates.password.update', $candidate) }}" class="rounded-2xl border border-zinc-800 bg-zinc-900 p-5">
                            @csrf
                            <h3 class="text-base font-semibold text-white"><i class="fas fa-lock mr-2 text-emerald-500"></i>Set a new password</h3>
                            <p class="mt-1 text-sm text-zinc-500">The aspirant logs in with this password and must then choose a new one.</p>
                            <div class="mt-4">
                                <label class="mb-2 block text-sm text-zinc-400" for="candidate_password">New password</label>
                                <input type="password" id="candidate_password" name="password" required autocomplete="new-password" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                                @error('password')<p class="mt-2 text-sm text-red-400">{{ $message }}</p>@enderror
                            </div>
                            <div class="mt-4">
                                <label class="mb-2 block text-sm text-zinc-400" for="candidate_password_confirmation">Confirm new password</label>
                                <input type="password" id="candidate_password_confirmation" name="password_confirmation" required autocomplete="new-password" class="w-full rounded-2xl border border-zinc-700 bg-zinc-800 px-4 py-3 text-white">
                            </div>
                            <button type="submit" class="mt-5 w-full rounded-2xl bg-emerald-600 py-3 font-semibold text-white hover:bg-emerald-700">
                                <i class="fas fa-check mr-2"></i>Update Password
                            </button>
                        </form>

                        <form method="POST" action="{{ route('candidates.password.reset', $candidate) }}" class="rounded-2xl border border-zinc-800 bg-zinc-900 p-5">
                            @csrf
                            <h3 class="text-base font-semibold text-white"><i class="fas fa-envelope mr-2 text-emerald-500"></i>Send a reset link</h3>
                            <p class="mt-1 text-sm text-zinc-500">We email a one-time link to the aspirant. The link expires after {{ (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60) }} minutes.</p>
                            <button type="submit" @disabled(blank($linkedUser->email)) class="mt-4 w-full rounded-2xl border border-emerald-600 py-3 font-semibold text-emerald-300 hover:bg-emerald-950 disabled:cursor-not-allowed disabled:border-zinc-700 disabled:text-zinc-500">
                                <i class="fas fa-paper-plane mr-2"></i>Email Reset Link
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabButtons = document.querySelectorAll('[data-candidate-tab-button]');
    const tabPanels = document.querySelectorAll('[data-candidate-tab-panel]');
    const profileTabButtons = document.querySelectorAll('[data-profile-tab-button]');
    const profileTabPanels = document.querySelectorAll('[data-profile-tab-panel]');
    const activeTabInput = document.querySelector('[data-active-candidate-tab]');
    const successFlash = document.querySelector('[data-candidate-success-flash]');
    const dismissSuccessFlash = () => {
        if (!successFlash) return;
        successFlash.classList.add('translate-y-[-8px]', 'opacity-0');
        window.setTimeout(() => successFlash.remove(), 300);
    };
    document.querySelector('[data-candidate-success-close]')?.addEventListener('click', dismissSuccessFlash);
    if (successFlash) window.setTimeout(dismissSuccessFlash, 6000);
    const warningFlash = document.querySelector('[data-candidate-warning-flash]');
    document.querySelector('[data-candidate-warning-close]')?.addEventListener('click', () => warningFlash?.remove());
    const requestedTab = (window.location.hash || '').replace('#', '');
    const requestedProfileTab = requestedTab.startsWith('profile-') ? requestedTab.replace('profile-', '') : '';
    const validCandidateTabs = Array.from(tabButtons, (button) => button.dataset.candidateTabButton);
    const validProfileTabs = Array.from(profileTabButtons, (button) => button.dataset.profileTabButton);
    const defaultCandidateTab = '{{ $errors->hasAny(["password", "account_email", "account_password"]) ? "account" : ($errors->hasAny(["sms_enabled", "sms_provider", "sms_base_url", "sms_sender_name", "sms_username", "sms_password"]) ? "tools" : "profile") }}';
    const defaultProfileTab = '{{ $errors->hasAny(["facebook_url", "x_url", "instagram_url", "tiktok_url", "youtube_url", "whatsapp_group_url", "linkedin_url", "palscity_url"]) ? "social" : ($errors->hasAny(["profile_picture", "cover_photo", "campaign_video_url", "campaign_song_url", "campaign_skiza_audio", "campaign_poster"]) ? "media" : ($errors->hasAny(["position_id", "political_party_id", "country", "county", "constituency", "ward"]) ? "political" : ($errors->has('support_contacts.*') ? "support" : "basic"))) }}';
    const initialCandidateTab = requestedProfileTab ? 'profile' : (validCandidateTabs.includes(requestedTab) ? requestedTab : defaultCandidateTab);
    const initialProfileTab = validProfileTabs.includes(requestedProfileTab) ? requestedProfileTab : defaultProfileTab;

    function activateCandidateTab(tab) {
        tabButtons.forEach((button) => {
            const active = button.dataset.candidateTabButton === tab;
            button.classList.toggle('active', active);
            button.classList.toggle('bg-emerald-600', active);
            button.classList.toggle('border-emerald-500', active);
            button.classList.toggle('text-white', active);
            button.classList.toggle('bg-zinc-950', !active);
            button.classList.toggle('border-zinc-800', !active);
            button.classList.toggle('text-zinc-400', !active);
        });

        tabPanels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.candidateTabPanel !== tab);
        });

        document.querySelectorAll('[data-candidate-submit-row]').forEach((row) => {
            row.classList.toggle('hidden', tab === 'account');
        });
    }

    function activateProfileTab(tab) {
        profileTabButtons.forEach((button) => {
            const active = button.dataset.profileTabButton === tab;
            button.classList.toggle('bg-emerald-600', active);
            button.classList.toggle('border-emerald-500', active);
            button.classList.toggle('text-white', active);
            button.classList.toggle('bg-zinc-950', !active);
            button.classList.toggle('border-zinc-800', !active);
            button.classList.toggle('text-zinc-400', !active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        profileTabPanels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.profileTabPanel !== tab);
        });
    }

    tabButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const tab = button.dataset.candidateTabButton;
            activateCandidateTab(tab);
            if (activeTabInput) activeTabInput.value = tab;
            history.replaceState(null, '', '#' + tab);
        });
    });

    profileTabButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const tab = button.dataset.profileTabButton;
            activateCandidateTab('profile');
            activateProfileTab(tab);
            if (activeTabInput) activeTabInput.value = 'profile-' + tab;
            history.replaceState(null, '', '#profile-' + tab);
        });
    });

    activateCandidateTab(initialCandidateTab);
    activateProfileTab(initialProfileTab);
    if (activeTabInput) {
        activeTabInput.value = initialCandidateTab === 'profile'
            ? 'profile-' + initialProfileTab
            : initialCandidateTab;
    }
    function initializeSupportContacts() {
        const panel = document.querySelector('[data-support-contacts-panel]');
        if (!panel) return;

        const list = panel.querySelector('[data-support-contact-list]');
        const template = document.querySelector('[data-support-contact-template]');
        const addButton = panel.querySelector('[data-add-support-contact]');

        function renumber() {
            panel.querySelectorAll('[data-support-contact-row]').forEach((row, index) => {
                row.querySelectorAll('[name^="support_contacts"], [data-name]').forEach((input) => {
                    const key = input.dataset.name || input.name.match(/\[([^\]]+)\]$/)?.[1];
                    if (key) input.name = `support_contacts[${index}][${key}]`;
                });
            });
        }

        addButton?.addEventListener('click', () => {
            if (!template || !list) return;
            list.appendChild(template.content.firstElementChild.cloneNode(true));
            renumber();
        });

        panel.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-support-contact]');
            if (!button) return;
            const row = button.closest('[data-support-contact-row]');
            row?.remove();
            renumber();
        });

        renumber();
    }

    initializeSupportContacts();

    const positionSelect = document.getElementById('positionSelect');
    const fieldsContainer = document.getElementById('jurisdictionFields');

    let currentCounty = @json(old('county', $candidate->county));
    let currentConstituency = @json(old('constituency', $candidate->constituency));
    let currentWard = @json(old('ward', $candidate->ward));

    function loadJurisdictionFields(positionName) {
        let html = '';

        const pos = positionName.toLowerCase();

        if (pos.includes('president')) {
            html = `
                <div class="md:col-span-3">
                    <label class="block text-sm text-zinc-400 mb-2">Country</label>
                    <input type="text" name="country" value="Kenya" readonly 
                           class="w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white">
                </div>`;
        } 
        else if (pos.includes('governor')) {
            html = createCountyField();
        } 
        else if (pos.includes('senator') || pos.includes('mp') || pos.includes('woman representative')) {
            html = createCountyField() + createConstituencyField();
        } 
        else if (pos.includes('mca')) {
            html = createCountyField() + createConstituencyField() + createWardField();
        } 
        else {
            html = createCountyField() + createConstituencyField() + createWardField();
        }

        fieldsContainer.innerHTML = html;
        initCascadingDropdowns();
    }

    function createCountyField() {
        return `
            <div>
                <label class="block text-sm text-zinc-400 mb-2">County</label>
                <select name="county" id="countySelect" class="w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white">
                    <option value="">Select County</option>
                </select>
            </div>`;
    }

    function createConstituencyField() {
        return `
            <div>
                <label class="block text-sm text-zinc-400 mb-2">Constituency</label>
                <select name="constituency" id="constituencySelect" class="w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white">
                    <option value="">Select Constituency</option>
                </select>
            </div>`;
    }

    function createWardField() {
        return `
            <div>
                <label class="block text-sm text-zinc-400 mb-2">Ward</label>
                <select name="ward" id="wardSelect" class="w-full bg-zinc-800 border border-zinc-700 rounded-2xl px-4 py-3 text-white">
                    <option value="">Select Ward</option>
                </select>
            </div>`;
    }

    function optionName(item) {
        return typeof item === 'object' && item !== null ? (item.name || item.label || '') : item;
    }

    function optionId(item) {
        return typeof item === 'object' && item !== null ? (item.id || '') : '';
    }

    function sameLocationName(left, right) {
        return String(left || '').trim().toLocaleLowerCase() === String(right || '').trim().toLocaleLowerCase();
    }

    function initCascadingDropdowns() {
        const countySelect = document.getElementById('countySelect');
        const constituencySelect = document.getElementById('constituencySelect');
        const wardSelect = document.getElementById('wardSelect');

        if (!countySelect) return;

        // Load Counties
        fetch('/api/counties')
            .then(res => res.json())
            .then(counties => {
                let selectedCountyId = '';

                counties.forEach(county => {
                    const name = optionName(county);
                    const id = optionId(county);
                    if (!name) return;
                    const opt = new Option(name, name);
                    opt.dataset.id = id;
                    if (sameLocationName(name, currentCounty)) {
                        opt.selected = true;
                        selectedCountyId = id;
                    }
                    countySelect.add(opt);
                });

                if (selectedCountyId && constituencySelect) {
                    loadConstituencies(selectedCountyId);
                }
            });

        if (countySelect) {
            countySelect.addEventListener('change', function() {
                const county = this.selectedOptions[0]?.dataset.id || this.value;
                currentConstituency = '';
                currentWard = '';
                if (constituencySelect) loadConstituencies(county);
                if (wardSelect) wardSelect.innerHTML = '<option value="">Select Ward</option>';
            });
        }

        if (constituencySelect) {
            constituencySelect.addEventListener('change', function() {
                loadWards(this.selectedOptions[0]?.dataset.id || '');
            });
        }
    }

    function loadConstituencies(county) {
        const constituencySelect = document.getElementById('constituencySelect');
        if (!constituencySelect) return;

        fetch(`/api/constituencies?county_id=${encodeURIComponent(county)}`)
            .then(res => res.json())
            .then(data => {
                let selectedConstituencyId = '';
                constituencySelect.innerHTML = '<option value="">Select Constituency</option>';

                data.forEach(consti => {
                    const name = optionName(consti);
                    const id = optionId(consti);
                    if (!name) return;
                    const opt = new Option(name, name);
                    opt.dataset.id = id;
                    if (sameLocationName(name, currentConstituency)) {
                        opt.selected = true;
                        selectedConstituencyId = id;
                    }
                    constituencySelect.add(opt);
                });

                if (selectedConstituencyId && document.getElementById('wardSelect')) {
                    loadWards(selectedConstituencyId);
                }
            });
    }

    function loadWards(constituency) {
        const wardSelect = document.getElementById('wardSelect');
        if (!wardSelect) return;

        fetch(`/api/wards?constituency_id=${encodeURIComponent(constituency)}`)
            .then(res => res.json())
            .then(data => {
                wardSelect.innerHTML = '<option value="">Select Ward</option>';
                data.forEach(ward => {
                    const name = optionName(ward);
                    if (!name) return;
                    const opt = new Option(name, name);
                    if (sameLocationName(name, currentWard)) opt.selected = true;
                    wardSelect.add(opt);
                });
            });
    }

    // Initialize on load
    const initialPositionName = positionSelect.options[positionSelect.selectedIndex].text;
    loadJurisdictionFields(initialPositionName);

    // Listen for position change
    positionSelect.addEventListener('change', function() {
        const positionName = this.options[this.selectedIndex].text;
        loadJurisdictionFields(positionName);
    });
});
</script>
@endpush
