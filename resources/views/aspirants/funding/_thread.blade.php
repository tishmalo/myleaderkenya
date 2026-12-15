{{--
    One month/day thread timeline.
    $months: from AspirantFundingService::supporterTimeline() or usageTimeline()
    $kind:   'contributions' (AspirantContribution items) or 'usage' (paid AspirantWithdrawal items)
--}}
@php
    $threadMoney = fn ($v) => 'KES '.number_format((float) $v, 2);
    $isUsage = $kind === 'usage';
    $noun = $isUsage ? 'payment' : 'contribution';
@endphp
<div class="fs-thread-scroll" tabindex="0" aria-label="{{ $isUsage ? 'Spending' : 'Contributions' }} by day, scrollable">
<div class="fs-history-timeline {{ $isUsage ? 'fs-usage-thread' : '' }}" data-thread="{{ $kind }}">
    @foreach($months as $month)
        <div class="fs-history-month">
            <h3>{{ $month['date']->format('F Y') }}</h3>
            @foreach($month['days'] as $day)
                @php($n = $day['items']->count())
                <div class="fs-thread">
                    <div class="fs-thread-label">
                        <span><i class="far fa-calendar"></i> {{ $day['day']->format('j M Y') }}</span>
                        <span>{{ $n }} {{ $noun }}{{ $n === 1 ? '' : 's' }}</span>
                        <strong>{{ $isUsage ? 'Spent ' : '' }}{{ $threadMoney($day['total']) }}</strong>
                    </div>
                    <div class="fs-thread-rail"><div class="fs-thread-track">
                        @foreach($day['items'] as $item)
                            <div class="fs-thread-item">
                                <article class="fs-thread-card">
                                    @if($isUsage)
                                        <div class="fs-thread-who"><i class="fas fa-receipt"></i> {{ $item->usageLabel() }}</div>
                                        <div class="fs-thread-amount">{{ $threadMoney($item->amount) }}</div>
                                        @if($item->usage_description)<p class="fs-thread-note">{{ $item->usage_description }}</p>@endif
                                        @if($item->relationLoaded('receipts') && $item->receipts->isNotEmpty())
                                            <div class="fs-receipts">
                                                @foreach($item->receipts as $receipt)
                                                    @if($receipt->fileUrl())<a href="{{ $receipt->fileUrl() }}" target="_blank" rel="noopener"><i class="fas fa-paperclip"></i> Receipt</a>@endif
                                                @endforeach
                                            </div>
                                        @endif
                                    @else
                                        <div class="fs-thread-who"><i class="fas {{ $item->is_anonymous ? 'fa-user-secret' : 'fa-hand-holding-heart' }}"></i> {{ $item->displayName() }}</div>
                                        <div class="fs-thread-amount">{{ $threadMoney($item->amount) }}</div>
                                        @if($item->message)<p>“{{ $item->message }}”</p>@endif
                                    @endif
                                    <div class="fs-small">{{ $item->paid_at->format('g:i a') }}</div>
                                </article>
                            </div>
                        @endforeach
                    </div></div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
</div>
