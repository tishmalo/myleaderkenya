@php
    $fundingTabs = [
        ['route' => 'funding.index', 'label' => 'Accounts', 'icon' => 'fa-hand-holding-dollar', 'permission' => 'funding.view'],
        ['route' => 'funding.contributions', 'label' => 'Contributions', 'icon' => 'fa-receipt', 'permission' => 'funding.view'],
        ['route' => 'funding.withdrawals', 'label' => 'Withdrawals', 'icon' => 'fa-money-bill-transfer', 'permission' => 'funding.view'],
        ['route' => 'funding.charges', 'label' => 'Charges & Fees', 'icon' => 'fa-percent', 'permission' => 'funding.charges'],
        ['route' => 'funding.settings', 'label' => 'Page Settings & Limits', 'icon' => 'fa-sliders', 'permission' => 'funding.charges'],
    ];
@endphp
<div class="flex flex-wrap gap-2 mb-6">
    @foreach($fundingTabs as $tab)
        @if(auth()->user()?->canAccess($tab['permission']))
            <a href="{{ route($tab['route']) }}"
               class="px-4 py-2 rounded-2xl text-sm font-medium flex items-center gap-2 {{ request()->routeIs($tab['route']) ? 'bg-emerald-600 text-white' : 'bg-zinc-900 border border-zinc-800 text-zinc-300 hover:bg-zinc-800' }}">
                <i class="fas {{ $tab['icon'] }}"></i> {{ $tab['label'] }}
            </a>
        @endif
    @endforeach
</div>

@if($errors->any())
    <div class="mb-6 rounded-2xl border border-red-500/40 bg-red-500/10 px-5 py-4 text-sm text-red-200">
        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif
