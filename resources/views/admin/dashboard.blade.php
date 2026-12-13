@extends('layouts.admin')

@section('title', __('messages.admin.dashboard_title_tag'))

@section('content')
    <section class="admin-dashboard">
        <div class="admin-dashboard__heading">
            <div>
                <p class="home-kicker">{{ __('messages.admin.administration_kicker') }}</p>
                <h1>{!! __('messages.admin.dashboard_heading') !!}</h1>
                <p>{{ __('messages.admin.dashboard_subtitle') }}</p>
            </div>
            <div class="admin-dashboard__status"><i></i><strong>{{ __('messages.admin.live_badge') }}</strong><span>{!! __('messages.admin.moderation_workspace') !!}</span></div>
        </div>

        <div class="admin-dashboard__layout">
            <aside class="admin-sidebar">
                <p class="admin-sidebar__label">{{ __('messages.admin.workspace_label') }}</p>
                <a class="admin-sidebar__link admin-sidebar__link--active" href="{{ route('admin.dashboard') }}"><span aria-hidden="true">&#9632;</span>{{ __('messages.admin.overview') }}</a>
                <a class="admin-sidebar__link" href="{{ route('admin.posts.index') }}"><span aria-hidden="true">&#9633;</span>{{ __('messages.admin.posts') }} @if ($attentionCount > 0)<b>{{ $attentionCount }}</b>@endif</a>
                <a class="admin-sidebar__link" href="{{ route('admin.users.index') }}"><span aria-hidden="true">&#9679;</span>{{ __('messages.admin.users') }}</a>
                <a class="admin-sidebar__link" href="#activity"><span aria-hidden="true">&#8599;</span>{{ __('messages.admin.activity') }}</a>
                <p class="admin-sidebar__label admin-sidebar__label--second">{{ __('messages.admin.quick_links') }}</p>
                <a class="admin-sidebar__link" href="{{ route('items.index') }}"><span aria-hidden="true">&#9906;</span>{{ __('messages.admin.view_public_board') }}</a>
                <a class="admin-sidebar__link" href="{{ route('home') }}"><span aria-hidden="true">&#8592;</span>{{ __('messages.admin.back_to_website') }}</a>
                <div class="admin-sidebar__admin"><span>{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ __('messages.admin.super_admin') }}</small></div></div>
            </aside>

            <div class="admin-dashboard__content">
                <div class="admin-stats" aria-label="{{ __('messages.admin.stats_aria') }}">
                    <div><span>{{ __('messages.admin.reports_today') }}</span><strong>{{ $reportsToday }}</strong><small class="admin-stat-up">{{ __('messages.admin.this_week_count', ['count' => $reportsWeek]) }}</small></div>
                    <div><span>{{ __('messages.admin.awaiting_review') }}</span><strong>{{ $attentionCount }}</strong><small>{{ __('messages.admin.needs_attention') }}</small></div>
                    <div><span>{{ __('messages.admin.active_members') }}</span><strong>{{ number_format($activeMembers) }}</strong><small class="admin-stat-up">{{ __('messages.admin.joined_this_week', ['count' => $newMembersWeek]) }}</small></div>
                    <div><span>{{ __('messages.admin.connections_made') }}</span><strong>{{ $connectionsMonth }}</strong><small>{{ __('messages.admin.this_month') }}</small></div>
                </div>

                <section class="admin-overview-grid" id="activity">
                    <div class="admin-panel admin-panel--chart">
                        <div class="admin-panel__heading"><div><p class="home-kicker">{{ __('messages.admin.community_pulse') }}</p><h2>{{ __('messages.admin.reports_this_week') }}</h2></div><span>{{ __('messages.admin.last_7_days') }}</span></div>
                        <div class="admin-chart" aria-label="{{ __('messages.admin.reports_chart_aria') }}">
                            @foreach ($chart as $bar)
                                <div><i style="height: {{ $bar['height'] }}%" title="{{ $bar['count'] }}"></i><small>{{ $bar['label'] }}</small></div>
                            @endforeach
                        </div>
                    </div>
                    <div class="admin-panel admin-panel--health">
                        <div class="admin-panel__heading"><div><p class="home-kicker">{{ __('messages.admin.platform_health') }}</p><h2>{{ __('messages.admin.good_signs') }}</h2></div><span class="admin-health-dot">{{ __('messages.admin.live_badge') }}</span></div>
                        <div class="admin-health"><div><strong>{{ $resolvedPct }}%</strong><span>{{ __('messages.admin.reports_resolved_pct') }}</span></div><div><strong>{{ $answeredPct }}%</strong><span>{{ __('messages.admin.claims_answered_pct') }}</span></div></div>
                        <p class="admin-panel__note"><span aria-hidden="true">&#10003;</span> {{ __('messages.admin.community_responding_well') }}</p>
                    </div>
                </section>

                <section class="admin-panel admin-panel--queue" id="posts">
                    <div class="admin-panel__heading"><div><p class="home-kicker">{{ __('messages.admin.moderation_queue') }}</p><h2>{{ __('messages.admin.posts_waiting') }}</h2></div><a href="{{ route('admin.posts.index') }}">{{ __('messages.admin.view_all') }} <span aria-hidden="true">&#8594;</span></a></div>
                    <div class="admin-queue">
                        @forelse ($queue as $item)
                            <div class="admin-queue__row">
                                <span class="admin-queue__icon {{ $item->open_reports_count > 0 ? 'admin-queue__icon--flagged' : ($item->type->value === 'lost' ? 'admin-queue__icon--lost' : 'admin-queue__icon--found') }}">{{ $item->open_reports_count > 0 ? '!' : ($item->type->value === 'lost' ? 'L' : 'F') }}</span>
                                <div>
                                    <strong>{{ $item->title }}</strong>
                                    <small>
                                        @if ($item->open_reports_count > 0)
                                            {{ __('messages.admin.flagged_by_line', ['count' => $item->open_reports_count, 'name' => $item->user->name]) }}
                                        @else
                                            {{ __('messages.admin.submitted_by_line', ['type' => __('messages.status.' . $item->type->value), 'time' => $item->created_at->diffForHumans(), 'name' => $item->user->name]) }}
                                        @endif
                                    </small>
                                </div>
                                <span class="admin-queue__tag {{ $item->open_reports_count > 0 ? 'admin-queue__tag--flagged' : '' }}">{{ $item->open_reports_count > 0 ? __('messages.admin.flagged') : __('messages.admin.review_tag') }}</span>
                                <form method="GET" action="{{ route('admin.posts.index') }}" style="margin:0">
                                    <input type="hidden" name="status" value="{{ $item->open_reports_count > 0 ? 'flagged' : 'pending' }}">
                                    <button type="submit" aria-label="{{ __('messages.admin.review_item_aria', ['title' => $item->title]) }}">&#8599;</button>
                                </form>
                            </div>
                        @empty
                            <p style="color:#667085;font-size:.9375rem;margin:0">{{ __('messages.admin.nothing_waiting') }}</p>
                        @endforelse
                    </div>
                </section>

                <section class="admin-panel admin-panel--users" id="users">
                    <div class="admin-panel__heading"><div><p class="home-kicker">{{ __('messages.admin.member_activity') }}</p><h2>{{ __('messages.admin.keep_eye_people') }}</h2></div><a href="{{ route('admin.users.index') }}">{{ __('messages.admin.manage_users') }} <span aria-hidden="true">&#8594;</span></a></div>
                    <div class="admin-user-list">
                        @forelse ($activity as $row)
                            <div>
                                <span class="admin-user-list__avatar{{ $loop->index === 1 ? ' admin-user-list__avatar--green' : ($loop->index === 2 ? ' admin-user-list__avatar--plain' : '') }}">{{ mb_strtoupper(mb_substr($row['name'], 0, 1)) }}</span>
                                <span>
                                    <strong>{{ $row['name'] }}</strong>
                                    <small>{{ $row['text'] }} · {{ $row['at']->diffForHumans() }}</small>
                                </span>
                                <b class="admin-user-list__online">{{ $row['label'] }}</b>
                            </div>
                        @empty
                            <p style="color:#667085;font-size:.9375rem;margin:0">{{ __('messages.admin.no_recent_activity') }}</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </section>
@endsection
