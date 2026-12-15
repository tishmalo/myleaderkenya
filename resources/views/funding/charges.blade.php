@extends('layouts.app')

@section('page_title', 'Charges & Fees')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="mb-6">
        <h1 class="text-3xl font-semibold flex items-center gap-3 text-white"><i class="fas fa-percent text-emerald-500"></i> Charges &amp; Fees</h1>
        <p class="text-sm text-zinc-500 mt-2">What the platform keeps, applied in this order. <strong class="text-zinc-300">Contribution</strong> charges come out of each contribution before it is credited to the aspirant. <strong class="text-zinc-300">Withdrawal</strong> charges come out of each amount an aspirant withdraws, so they receive the rest. A percentage is taken from the amount; a fixed charge is a flat amount each time. Changes apply to new contributions and withdrawal requests only.</p>
    </div>

    @include('funding._tabs')

    <div class="bg-zinc-900 border border-zinc-800 rounded-3xl overflow-hidden mb-6">
        <table class="w-full text-sm">
            <thead class="bg-zinc-950 text-zinc-400">
                <tr>
                    <th class="px-5 py-4 text-left">Name</th>
                    <th class="px-5 py-4 text-left">Applies to</th>
                    <th class="px-5 py-4 text-left">Type</th>
                    <th class="px-5 py-4 text-left">Value</th>
                    <th class="px-5 py-4 text-left">Order</th>
                    <th class="px-5 py-4 text-left">Active</th>
                    <th class="px-5 py-4"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @forelse($charges as $charge)
                    <tr>
                        <td colspan="7" class="px-5 py-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <form method="POST" action="{{ route('funding.charges.update', $charge) }}" class="flex flex-1 flex-wrap items-center gap-3">
                                    @csrf @method('PUT')
                                    <input type="text" name="name" value="{{ $charge->name }}" required maxlength="80" class="flex-1 min-w-[160px] bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white">
                                    <select name="applies_to" class="min-w-[150px] bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white">
                                        @foreach($appliesTo as $key => $label)
                                            <option value="{{ $key }}" @selected($charge->applies_to === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <select name="type" class="bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white">
                                        <option value="percent" @selected($charge->type === 'percent')>Percent</option>
                                        <option value="fixed" @selected($charge->type === 'fixed')>Fixed (KES)</option>
                                    </select>
                                    <input type="number" step="0.01" min="0" name="value" value="{{ $charge->value }}" required class="w-28 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white">
                                    <input type="number" min="0" name="sort_order" value="{{ $charge->sort_order }}" class="w-20 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white">
                                    <label class="flex items-center gap-2 text-zinc-300"><input type="checkbox" name="is_active" value="1" @checked($charge->is_active)> Active</label>
                                    <button class="bg-zinc-800 hover:bg-zinc-700 rounded-xl px-4 py-2 text-xs font-medium">Save</button>
                                </form>
                                <form method="POST" action="{{ route('funding.charges.destroy', $charge) }}" onsubmit="return confirm('Remove this charge?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-400 hover:text-red-300 text-xs px-2"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-8 text-center text-zinc-500">No charges: aspirants receive full contributions and full withdrawals.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <form method="POST" action="{{ route('funding.charges.store') }}" class="bg-zinc-900 border border-zinc-800 rounded-3xl p-5 flex flex-wrap items-end gap-3">
        @csrf
        <div class="flex-1 min-w-[180px]">
            <label class="block text-xs uppercase tracking-wider text-zinc-500 mb-2">New charge</label>
            <input type="text" name="name" required maxlength="80" placeholder="e.g. Transaction cost" class="w-full bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white">
        </div>
        <select name="applies_to" class="min-w-[150px] bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white" aria-label="Applies to">
            @foreach($appliesTo as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
        <select name="type" class="bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white">
            <option value="percent">Percent</option>
            <option value="fixed">Fixed (KES)</option>
        </select>
        <input type="number" step="0.01" min="0" name="value" required placeholder="Value" class="w-28 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white">
        <input type="number" min="0" name="sort_order" value="{{ $charges->count() + 1 }}" class="w-20 bg-zinc-950 border border-zinc-800 rounded-xl px-3 py-2 text-white">
        <input type="hidden" name="is_active" value="1">
        <button class="bg-emerald-600 hover:bg-emerald-700 rounded-xl px-5 py-2 text-sm font-medium"><i class="fas fa-plus mr-1"></i>Add</button>
    </form>
</div>
@endsection
