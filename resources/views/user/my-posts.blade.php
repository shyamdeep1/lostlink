@extends('layouts.app')

@section('content')
    <section class="posts-page">
        @if (session('status'))
            <p style="color:#067647;font-size:.875rem;margin:0 0 1rem">{{ session('status') }}</p>
        @endif
        <div class="posts-page__heading">
            <div>
                <p class="home-kicker">{{ __('messages.my_posts.heading_kicker') }}</p>
                <h1>{!! __('messages.my_posts.heading_title') !!}</h1>
                <p>{{ __('messages.my_posts.heading_copy') }}</p>
            </div>
            <div class="posts-page__count"><strong>{{ str_pad((string) $totalCount, 2, '0', STR_PAD_LEFT) }}</strong><span>{!! __('messages.my_posts.count_caption') !!}</span></div>
        </div>

        <section class="posts-panel" aria-labelledby="posts-title">
            <div class="posts-panel__topline">
                <div>
                    <p class="home-kicker">{{ __('messages.my_posts.reports_kicker') }}</p>
                    <h2 id="posts-title">{{ __('messages.my_posts.reports_title') }}</h2>
                </div>
                <a class="home-button home-button--dark" href="{{ route('items.create.lost') }}">{{ __('messages.my_posts.new_report') }} <span aria-hidden="true">&#8599;</span></a>
            </div>

            <div class="posts-toolbar">
                <div class="posts-tabs" role="group" aria-label="{{ __('messages.my_posts.filter_aria') }}">
                    <a class="posts-tab{{ $filter === 'all' ? ' posts-tab--active' : '' }}" href="{{ route('my-posts', array_filter(['q' => $q])) }}">{{ __('messages.status.all') }} <span>{{ $totalCount }}</span></a>
                    <a class="posts-tab{{ $filter === 'lost' ? ' posts-tab--active' : '' }}" href="{{ route('my-posts', array_filter(['filter' => 'lost', 'q' => $q])) }}">{{ __('messages.status.lost') }} <span>{{ $lostCount }}</span></a>
                    <a class="posts-tab{{ $filter === 'found' ? ' posts-tab--active' : '' }}" href="{{ route('my-posts', array_filter(['filter' => 'found', 'q' => $q])) }}">{{ __('messages.status.found') }} <span>{{ $foundCount }}</span></a>
                    <a class="posts-tab{{ $filter === 'resolved' ? ' posts-tab--active' : '' }}" href="{{ route('my-posts', array_filter(['filter' => 'resolved', 'q' => $q])) }}">{{ __('messages.status.resolved') }} <span>{{ $resolvedCount }}</span></a>
                </div>
                <form method="GET" action="{{ route('my-posts') }}" role="search" style="margin:0">
                    @if ($filter !== 'all')
                        <input type="hidden" name="filter" value="{{ $filter }}">
                    @endif
                    <label class="posts-search" for="posts-search">
                        <span aria-hidden="true">&#9906;</span>
                        <input id="posts-search" name="q" value="{{ $q }}" type="search" placeholder="{{ __('messages.my_posts.search_placeholder') }}">
                    </label>
                </form>
            </div>

            <div class="posts-list" data-posts-list>
                @foreach ($items as $item)
                    @php
                        $isResolved = $item->status === \App\Enums\ItemStatus::Resolved;
                        $visual = $isResolved ? 'resolved' : $item->type->value;
                        $dateLabel = $item->date_occurred->isToday()
                            ? __('messages.items_index.date_today')
                            : ($item->date_occurred->isYesterday()
                                ? __('messages.items_index.date_yesterday')
                                : $item->date_occurred->translatedFormat('D, j M'));
                        if ($isResolved) {
                            $stateClass = 'resolved'; $stateText = __('messages.status.returned');
                        } elseif ($item->status === \App\Enums\ItemStatus::Active && $item->pending_claims_count > 0) {
                            $stateClass = 'match'; $stateText = __('messages.status.claims_to_review');
                        } elseif ($item->status === \App\Enums\ItemStatus::Active) {
                            $stateClass = 'active'; $stateText = __('messages.status.active');
                        } else {
                            $stateClass = 'active'; $stateText = $item->status === \App\Enums\ItemStatus::Pending ? __('messages.status.awaiting_approval') : __('messages.status.not_published');
                        }
                    @endphp
                    <article class="post-row" data-post-status="{{ $visual }}">
                        <div class="post-row__visual post-row__visual--{{ $visual }}"><span aria-hidden="true">@if ($visual === 'lost')&#9679;@else&#10003;@endif</span></div>
                        <div class="post-row__body"><p class="post-row__category">{{ __('messages.status.' . $item->type->value) }} · {{ $item->category->display_name }}</p><h3>{{ $item->title }}</h3><p class="post-row__location"><span aria-hidden="true">&#9906;</span> {{ $item->location }} · {{ $dateLabel }}</p></div>
                        <span class="post-row__state post-row__state--{{ $stateClass }}">{{ $stateText }}</span>
                        <a class="post-row__action" href="{{ route('items.show', $item) }}" aria-label="{{ __('messages.my_posts.view_report_aria', ['title' => $item->title]) }}">&#8599;</a>
                    </article>
                @endforeach
            </div>

            <div class="posts-empty" data-posts-empty @if ($items->isNotEmpty()) hidden @endif>
                <span aria-hidden="true">&#9906;</span>
                <h3>{{ __('messages.my_posts.empty_title') }}</h3>
                <p>{{ __('messages.my_posts.empty_copy') }}</p>
            </div>

            @if ($items->hasPages())
                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:1rem;padding-top:1rem;border-top:1px solid var(--nav-line,#eaecf0);font-size:12px;color:var(--nav-muted,#667085)">
                    @if ($items->onFirstPage())
                        <span style="color:#98a2b3;cursor:not-allowed">{{ __('messages.pagination.previous') }}</span>
                    @else
                        <a href="{{ $items->previousPageUrl() }}" style="color:var(--nav-ink,#101828);font-weight:700;text-decoration:none">{{ __('messages.pagination.previous') }}</a>
                    @endif

                    <span>{{ __('messages.pagination.page_x_of_y', ['current' => $items->currentPage(), 'last' => $items->lastPage()]) }}</span>

                    @if ($items->hasMorePages())
                        <a href="{{ $items->nextPageUrl() }}" style="color:var(--nav-ink,#101828);font-weight:700;text-decoration:none">{{ __('messages.pagination.next') }}</a>
                    @else
                        <span style="color:#98a2b3;cursor:not-allowed">{{ __('messages.pagination.next') }}</span>
                    @endif
                </div>
            @endif
        </section>
    </section>
@endsection
