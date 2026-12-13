@extends('layouts.admin')

@section('title', __('messages.admin.posts_title_tag'))

@section('content')
    <section class="admin-posts-page">
        <div class="admin-posts-page__heading">
            <div><p class="home-kicker">{{ __('messages.admin.administration_kicker') }}</p><h1>{!! __('messages.admin.posts_heading') !!}</h1><p>{{ __('messages.admin.posts_subtitle') }}</p></div>
            <div class="admin-posts-page__count"><strong data-post-count>{{ $attentionCount }}</strong><span>{!! __('messages.admin.posts_waiting_badge') !!}</span></div>
        </div>

        <div class="admin-posts-layout">
            <aside class="admin-sidebar">
                <p class="admin-sidebar__label">{{ __('messages.admin.workspace_label') }}</p>
                <a class="admin-sidebar__link" href="{{ route('admin.dashboard') }}"><span aria-hidden="true">&#9632;</span>{{ __('messages.admin.overview') }}</a>
                <a class="admin-sidebar__link admin-sidebar__link--active" href="{{ route('admin.posts.index') }}"><span aria-hidden="true">&#9633;</span>{{ __('messages.admin.posts') }} @if ($attentionCount > 0)<b>{{ $attentionCount }}</b>@endif</a>
                <a class="admin-sidebar__link" href="{{ route('admin.users.index') }}"><span aria-hidden="true">&#9679;</span>{{ __('messages.admin.users') }}</a>
                <a class="admin-sidebar__link" href="{{ route('admin.dashboard').'#activity' }}"><span aria-hidden="true">&#8599;</span>{{ __('messages.admin.activity') }}</a>
                <p class="admin-sidebar__label admin-sidebar__label--second">{{ __('messages.admin.quick_links') }}</p>
                <a class="admin-sidebar__link" href="{{ route('items.index') }}"><span aria-hidden="true">&#9906;</span>{{ __('messages.admin.view_public_board') }}</a>
                <a class="admin-sidebar__link" href="{{ route('home') }}"><span aria-hidden="true">&#8592;</span>{{ __('messages.admin.back_to_website') }}</a>
                <div class="admin-sidebar__admin"><span>{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ __('messages.admin.super_admin') }}</small></div></div>
            </aside>

            <section class="admin-posts-panel" aria-labelledby="admin-posts-title">
                <div class="admin-posts-panel__heading"><div><p class="home-kicker">{{ __('messages.admin.moderation_queue') }}</p><h2 id="admin-posts-title">{{ __('messages.admin.posts_waiting') }}</h2></div><span>{{ __('messages.admin.updated_just_now') }}</span></div>

                @if (session('status'))
                    <p style="color:#067647;font-size:.875rem;margin:0 0 1rem">{{ session('status') }}</p>
                @endif

                <div class="admin-posts-toolbar">
                    <div class="admin-posts-tabs" role="group" aria-label="{{ __('messages.admin.filter_posts_aria') }}">
                        <a class="admin-posts-tab {{ $status === 'pending' ? 'admin-posts-tab--active' : '' }}" href="{{ route('admin.posts.index', array_filter(['status' => 'pending', 'q' => $q])) }}">{{ __('messages.admin.pending') }} <span>{{ $pendingCount }}</span></a>
                        <a class="admin-posts-tab {{ $status === 'flagged' ? 'admin-posts-tab--active' : '' }}" href="{{ route('admin.posts.index', array_filter(['status' => 'flagged', 'q' => $q])) }}">{{ __('messages.admin.flagged') }} <span>{{ $flaggedCount }}</span></a>
                        <a class="admin-posts-tab {{ $status === 'approved' ? 'admin-posts-tab--active' : '' }}" href="{{ route('admin.posts.index', array_filter(['status' => 'approved', 'q' => $q])) }}">{{ __('messages.admin.approved') }} <span>{{ $approvedCount }}</span></a>
                        <a class="admin-posts-tab {{ $status === 'rejected' ? 'admin-posts-tab--active' : '' }}" href="{{ route('admin.posts.index', array_filter(['status' => 'rejected', 'q' => $q])) }}">{{ __('messages.status.rejected') }} <span>{{ $rejectedCount }}</span></a>
                    </div>
                    <form method="GET" action="{{ route('admin.posts.index') }}" role="search" style="margin:0">
                        <input type="hidden" name="status" value="{{ $status }}">
                        <label class="admin-posts-search" for="admin-posts-search">
                            <span aria-hidden="true">&#9906;</span>
                            <input id="admin-posts-search" type="search" name="q" value="{{ $q }}" placeholder="{{ __('messages.admin.search_reports') }}">
                        </label>
                    </form>
                </div>

                <div class="admin-post-list" data-post-list>
                    @foreach ($items as $item)
                        <article class="admin-post-row" data-post-state="{{ $status }}" data-post-kind="{{ $item->type->value }}">
                            <div class="admin-post-row__visual {{ $status === 'flagged' ? 'admin-post-row__visual--flagged' : ($item->type->value === 'lost' ? 'admin-post-row__visual--lost' : 'admin-post-row__visual--found') }}">
                                {{ $status === 'flagged' ? '!' : ($item->type->value === 'lost' ? 'L' : 'F') }}
                            </div>
                            <div class="admin-post-row__body">
                                <div>
                                    <span class="admin-post-row__type">{{ $item->type->value === 'lost' ? __('messages.admin.lost_report') : __('messages.admin.found_report') }}</span>
                                    <span class="admin-post-row__time">{{ $item->created_at->diffForHumans() }}</span>
                                </div>
                                <h3><a href="{{ route('items.show', $item) }}" style="color:inherit;text-decoration:none">{{ $item->title }}</a></h3>
                                <p>
                                    @if ($status === 'flagged' && $item->reports->isNotEmpty())
                                        {{ __('messages.admin.flagged_by_reason_line', ['count' => $item->open_reports_count, 'reason' => $item->reports->first()->reason, 'name' => $item->user->name]) }}
                                    @else
                                        {{ __('messages.admin.submitted_by_location', ['name' => $item->user->name, 'location' => $item->location]) }}
                                    @endif
                                </p>
                            </div>
                            @if ($status === 'pending')
                                <span class="admin-post-row__flag">{{ __('messages.admin.new_badge') }}</span>
                            @elseif ($status === 'flagged')
                                <span class="admin-post-row__flag admin-post-row__flag--warning">{{ __('messages.admin.flagged') }}</span>
                            @elseif ($status === 'approved')
                                <span class="admin-post-row__flag admin-post-row__flag--approved">{{ __('messages.admin.live_badge') }}</span>
                            @else
                                <span class="admin-post-row__flag">{{ __('messages.status.rejected') }}</span>
                            @endif
                            <div class="admin-post-row__actions">
                                @if ($status === 'pending' || $status === 'flagged')
                                    <form method="POST" action="{{ route('admin.posts.approve', $item) }}" style="display:inline;margin:0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="admin-post-action admin-post-action--approve">{{ __('messages.admin.approve') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.posts.reject', $item) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('messages.confirm.remove_post')) }})" style="display:inline;margin:0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="admin-post-action">{{ __('messages.admin.reject') }}</button>
                                    </form>
                                @elseif ($status === 'approved')
                                    <form method="POST" action="{{ route('admin.posts.reject', $item) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('messages.confirm.remove_post')) }})" style="display:inline;margin:0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="admin-post-action">{{ __('messages.admin.archive') }}</button>
                                    </form>
                                @elseif ($status === 'rejected')
                                    <form method="POST" action="{{ route('admin.posts.approve', $item) }}" style="display:inline;margin:0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="admin-post-action admin-post-action--approve">{{ __('messages.admin.restore') }}</button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="admin-posts-empty" data-posts-empty @if ($items->isNotEmpty()) hidden @endif>
                    <span aria-hidden="true">&#9906;</span>
                    <h3>{{ __('messages.admin.no_reports_title') }}</h3>
                    <p>{{ __('messages.admin.no_reports_subtitle') }}</p>
                </div>
                <div class="admin-posts-panel__footer">
                    <span>{!! __('messages.admin.showing_reports', ['count' => $items->count()]) !!}</span>
                </div>

                @if ($items->hasPages())
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:1rem;padding-top:1rem;border-top:1px solid var(--nav-line,#eaecf0);font-size:12px;color:var(--nav-muted,#667085)">
                        @if ($items->onFirstPage())
                            <span style="color:#98a2b3;cursor:not-allowed">{{ __('messages.admin.previous') }}</span>
                        @else
                            <a href="{{ $items->previousPageUrl() }}" style="color:var(--nav-ink,#101828);font-weight:700;text-decoration:none">{{ __('messages.admin.previous') }}</a>
                        @endif

                        <span>{{ __('messages.admin.page_of', ['current' => $items->currentPage(), 'last' => $items->lastPage()]) }}</span>

                        @if ($items->hasMorePages())
                            <a href="{{ $items->nextPageUrl() }}" style="color:var(--nav-ink,#101828);font-weight:700;text-decoration:none">{{ __('messages.admin.next') }}</a>
                        @else
                            <span style="color:#98a2b3;cursor:not-allowed">{{ __('messages.admin.next') }}</span>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </section>
@endsection
