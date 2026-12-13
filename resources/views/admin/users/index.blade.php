@extends('layouts.admin')

@section('title', __('messages.admin.users_title_tag'))

@section('content')
    <section class="admin-users-page">
        <div class="admin-users-page__heading">
            <div><p class="home-kicker">{{ __('messages.admin.administration_kicker') }}</p><h1>{!! __('messages.admin.users_heading') !!}</h1><p>{{ __('messages.admin.users_subtitle') }}</p></div>
            <div class="admin-users-page__count"><strong data-user-count>{{ number_format($activeCount) }}</strong><span>{!! __('messages.admin.active_members_badge') !!}</span></div>
        </div>

        <div class="admin-users-layout">
            <aside class="admin-sidebar">
                <p class="admin-sidebar__label">{{ __('messages.admin.workspace_label') }}</p>
                <a class="admin-sidebar__link" href="{{ route('admin.dashboard') }}"><span aria-hidden="true">&#9632;</span>{{ __('messages.admin.overview') }}</a>
                <a class="admin-sidebar__link" href="{{ route('admin.posts.index') }}"><span aria-hidden="true">&#9633;</span>{{ __('messages.admin.posts') }} @if ($attentionCount > 0)<b>{{ $attentionCount }}</b>@endif</a>
                <a class="admin-sidebar__link admin-sidebar__link--active" href="{{ route('admin.users.index') }}"><span aria-hidden="true">&#9679;</span>{{ __('messages.admin.users') }}</a>
                <a class="admin-sidebar__link" href="{{ route('admin.dashboard').'#activity' }}"><span aria-hidden="true">&#8599;</span>{{ __('messages.admin.activity') }}</a>
                <p class="admin-sidebar__label admin-sidebar__label--second">{{ __('messages.admin.quick_links') }}</p>
                <a class="admin-sidebar__link" href="{{ route('items.index') }}"><span aria-hidden="true">&#9906;</span>{{ __('messages.admin.view_public_board') }}</a>
                <a class="admin-sidebar__link" href="{{ route('home') }}"><span aria-hidden="true">&#8592;</span>{{ __('messages.admin.back_to_website') }}</a>
                <div class="admin-sidebar__admin"><span>{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ __('messages.admin.super_admin') }}</small></div></div>
            </aside>

            <section class="admin-users-panel" aria-labelledby="admin-users-title">
                <div class="admin-users-panel__heading"><div><p class="home-kicker">{{ __('messages.admin.member_directory') }}</p><h2 id="admin-users-title">{{ __('messages.admin.users_panel_title') }}</h2></div><span class="admin-users-panel__updated">{{ __('messages.admin.updated_just_now') }}</span></div>

                @if (session('status'))
                    <p style="color:#067647;font-size:.875rem;margin:0 0 1rem">{{ session('status') }}</p>
                @endif

                <div class="admin-users-toolbar">
                    <div class="admin-users-tabs" role="group" aria-label="{{ __('messages.admin.filter_users_aria') }}">
                        <a class="admin-users-tab{{ $status === 'all' ? ' admin-users-tab--active' : '' }}" href="{{ route('admin.users.index', array_filter(['q' => $q])) }}">{{ __('messages.status.all') }} <span>{{ $totalCount }}</span></a>
                        <a class="admin-users-tab{{ $status === 'active' ? ' admin-users-tab--active' : '' }}" href="{{ route('admin.users.index', array_filter(['status' => 'active', 'q' => $q])) }}">{{ __('messages.status.active') }} <span>{{ $activeCount }}</span></a>
                        <a class="admin-users-tab{{ $status === 'disabled' ? ' admin-users-tab--active' : '' }}" href="{{ route('admin.users.index', array_filter(['status' => 'disabled', 'q' => $q])) }}">{{ __('messages.admin.disabled_tab') }} <span>{{ $disabledCount }}</span></a>
                    </div>
                    <form method="GET" action="{{ route('admin.users.index') }}" role="search" style="margin:0">
                        @if ($status !== 'all')
                            <input type="hidden" name="status" value="{{ $status }}">
                        @endif
                        <label class="admin-users-search" for="admin-users-search">
                            <span aria-hidden="true">&#9906;</span>
                            <input id="admin-users-search" name="q" value="{{ $q }}" type="search" placeholder="{{ __('messages.admin.search_members') }}">
                        </label>
                    </form>
                </div>

                <div class="admin-user-table" data-user-table>
                    <div class="admin-user-table__head"><span>{{ __('messages.admin.col_member') }}</span><span>{{ __('messages.admin.col_joined') }}</span><span>{{ __('messages.admin.col_reports') }}</span><span>{{ __('messages.admin.col_status') }}</span><span>{{ __('messages.admin.col_access') }}</span></div>
                    @foreach ($users as $user)
                        @php
                            $isSelf = $user->is(auth()->user());
                            $avatarModifiers = ['', ' admin-user-row__avatar--green', ' admin-user-row__avatar--plain', ' admin-user-row__avatar--lime'];
                            $avatarClass = $user->is_active ? $avatarModifiers[$user->id % 4] : ' admin-user-row__avatar--muted';
                        @endphp
                        <div class="admin-user-row" data-user-status="{{ $user->is_active ? 'active' : 'disabled' }}">
                            <div class="admin-user-row__member"><span class="admin-user-row__avatar{{ $avatarClass }}">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span><span><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></span></div>
                            <span>{{ $user->created_at->translatedFormat('M d, Y') }}</span>
                            <span>{{ str_pad((string) $user->items_count, 2, '0', STR_PAD_LEFT) }}</span>
                            <span><b class="admin-user-status admin-user-status--{{ $user->is_active ? 'active' : 'disabled' }}" data-user-label>{{ $user->is_active ? __('messages.status.active') : __('messages.admin.disabled_tab') }}</b></span>
                            <label class="admin-user-toggle" aria-label="{{ ($user->is_active ? __('messages.admin.disable') : __('messages.admin.enable')) . ' ' . $user->name }}"><input type="checkbox" form="toggle-user-{{ $user->id }}" data-user-toggle @checked($user->is_active) @disabled($isSelf)><i></i></label>
                        </div>
                    @endforeach
                </div>

                @foreach ($users as $user)
                    <form id="toggle-user-{{ $user->id }}" method="POST" action="{{ route('admin.users.toggle-status', $user) }}" hidden>@csrf @method('PATCH')</form>
                @endforeach

                <div class="admin-users-empty" data-users-empty @if ($users->isNotEmpty()) hidden @endif><span aria-hidden="true">&#9906;</span><h3>{{ __('messages.admin.no_members_title') }}</h3><p>{{ __('messages.admin.no_members_subtitle') }}</p></div>
                <div class="admin-users-panel__footer"><span>{!! __('messages.admin.showing_members', ['count' => $users->count(), 'total' => number_format($users->total())]) !!}</span><a href="#">{{ __('messages.admin.export_directory') }} <span aria-hidden="true">&#8599;</span></a></div>

                @if ($users->hasPages())
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:1rem;padding-top:1rem;border-top:1px solid var(--nav-line,#eaecf0);font-size:12px;color:var(--nav-muted,#667085)">
                        @if ($users->onFirstPage())
                            <span style="color:#98a2b3;cursor:not-allowed">{{ __('messages.admin.previous') }}</span>
                        @else
                            <a href="{{ $users->previousPageUrl() }}" style="color:var(--nav-ink,#101828);font-weight:700;text-decoration:none">{{ __('messages.admin.previous') }}</a>
                        @endif

                        <span>{{ __('messages.admin.page_of', ['current' => $users->currentPage(), 'last' => $users->lastPage()]) }}</span>

                        @if ($users->hasMorePages())
                            <a href="{{ $users->nextPageUrl() }}" style="color:var(--nav-ink,#101828);font-weight:700;text-decoration:none">{{ __('messages.admin.next') }}</a>
                        @else
                            <span style="color:#98a2b3;cursor:not-allowed">{{ __('messages.admin.next') }}</span>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </section>

    <script>
        (() => {
            const confirmDisableMessage = {{ \Illuminate\Support\Js::from(__('messages.confirm.disable_member')) }};
            document.querySelectorAll('[data-user-toggle]').forEach((toggle) => {
                toggle.addEventListener('change', () => {
                    if (!toggle.checked && !confirm(confirmDisableMessage)) {
                        toggle.checked = true;
                        return;
                    }
                    toggle.form.submit();
                });
            });
        })();
    </script>
@endsection
