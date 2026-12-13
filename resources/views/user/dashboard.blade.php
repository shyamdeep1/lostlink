@extends('layouts.app')

@section('content')
    <section class="dashboard-page">
        <div class="dashboard-heading">
            <div>
                <p class="home-kicker">{{ __('messages.dashboard.kicker') }}</p>
                <h1>{!! __('messages.dashboard.hello', ['name' => '<em>' . e(\Illuminate\Support\Str::before(trim(auth()->user()->name), ' ')) . '.</em>']) !!}</h1>
                <p>{{ __('messages.dashboard.hero_copy') }}</p>
            </div>
            <a class="home-button home-button--dark" href="{{ route('items.create.lost') }}">{{ __('messages.nav.report_item') }} <span aria-hidden="true">&#8599;</span></a>
        </div>

        <div class="dashboard-stats" aria-label="{{ __('messages.dashboard.stats_aria') }}">
            <div class="dashboard-stat dashboard-stat--highlight">
                <span>{{ __('messages.account.active_reports') }}</span>
                <strong>{{ str_pad((string) $activeCount, 2, '0', STR_PAD_LEFT) }}</strong>
                <small>{{ __('messages.dashboard.stat_active_hint') }}</small>
            </div>
            <div class="dashboard-stat">
                <span>{{ __('messages.dashboard.stat_claims_to_review') }}</span>
                <strong>{{ str_pad((string) $pendingClaimsCount, 2, '0', STR_PAD_LEFT) }}</strong>
                <small>{{ __('messages.dashboard.stat_claims_hint') }}</small>
            </div>
            <div class="dashboard-stat">
                <span>{{ __('messages.account.items_returned') }}</span>
                <strong>{{ str_pad((string) $resolvedCount, 2, '0', STR_PAD_LEFT) }}</strong>
                <small>{{ __('messages.dashboard.stat_returned_hint') }}</small>
            </div>
        </div>

        <div class="dashboard-main-grid">
            <section class="dashboard-reports" aria-labelledby="dashboard-reports-title">
                <div class="dashboard-section-heading">
                    <div>
                        <p class="home-kicker">{{ __('messages.dashboard.reports_kicker') }}</p>
                        <h2 id="dashboard-reports-title">{{ __('messages.dashboard.reports_title') }}</h2>
                    </div>
                    <a href="{{ route('my-posts') }}">{{ __('messages.actions.view_all') }} <span aria-hidden="true">&#8594;</span></a>
                </div>
                <div class="dashboard-report-grid">
                    @forelse ($items as $item)
                        @php
                            $dateLabel = $item->date_occurred->isToday()
                                ? __('messages.items_index.date_today')
                                : ($item->date_occurred->isYesterday()
                                    ? __('messages.items_index.date_yesterday')
                                    : $item->date_occurred->translatedFormat('D, j M'));
                            $image = $item->images->first() ? asset('storage/' . $item->images->first()->path) : null;
                        @endphp
                        <x-item-card
                            title="{{ $item->title }}"
                            status="{{ $item->type->value }}"
                            category="{{ $item->category->display_name }}"
                            location="{{ $item->location }}"
                            date="{{ $dateLabel }}"
                            href="{{ route('items.show', $item) }}"
                            :image="$image"
                        />
                    @empty
                        <p style="color:#667085;font-size:.9375rem;margin:0">{{ __('messages.dashboard.empty_reports') }}</p>
                    @endforelse
                </div>
            </section>

            <aside class="dashboard-activity" aria-labelledby="dashboard-activity-title">
                <div class="dashboard-section-heading">
                    <div>
                        <p class="home-kicker">{{ __('messages.dashboard.activity_kicker') }}</p>
                        <h2 id="dashboard-activity-title">{{ __('messages.dashboard.activity_title') }}</h2>
                    </div>
                </div>
                <div class="dashboard-timeline">
                    @forelse ($notifications as $notification)
                        @php
                            $isDecision = $notification->type === \App\Notifications\ClaimStatusChanged::class;
                            $approved = $isDecision && ($notification->data['status'] ?? null) === 'approved';
                        @endphp
                        <div class="dashboard-timeline__item {{ $notification->read_at === null ? 'dashboard-timeline__item--active' : '' }}">
                            <span class="dashboard-timeline__marker">@if ($isDecision && $approved)&#10003;@elseif ($isDecision)&#10005;@else&#8599;@endif</span>
                            <div><strong>{{ $isDecision ? ($approved ? __('messages.notifications.claim_approved') : __('messages.notifications.claim_rejected')) : __('messages.notifications.claim_received') }}</strong><p>{{ $notification->data['item_title'] }}</p><time>{{ $notification->created_at->diffForHumans() }}</time></div>
                        </div>
                    @empty
                        <p style="color:#667085;font-size:.9375rem;margin:0">{{ __('messages.dashboard.empty_activity') }}</p>
                    @endforelse
                </div>
                <a class="dashboard-activity__link" href="{{ route('claims.mine') }}">{{ __('messages.dashboard.see_my_claims') }} <span aria-hidden="true">&#8594;</span></a>
            </aside>
        </div>

        <section class="dashboard-callout" aria-labelledby="dashboard-callout-title">
            <div class="dashboard-callout__icon" aria-hidden="true">&#10003;</div>
            <div>
                <p class="home-kicker">{{ __('messages.dashboard.callout_kicker') }}</p>
                <h2 id="dashboard-callout-title">{{ __('messages.dashboard.callout_title') }}</h2>
            </div>
            <a class="home-button home-button--lime" href="{{ route('items.create.found') }}">{{ __('messages.dashboard.report_found_item') }} <span aria-hidden="true">&#8599;</span></a>
        </section>
    </section>
@endsection
