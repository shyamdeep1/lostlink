@extends('layouts.app')

@section('content')
    <section class="profile-page">
        @if (session('status'))
            <p style="color:#067647;font-size:.875rem;margin:0 0 1rem">{{ session('status') }}</p>
        @endif
        <div class="profile-page__header">
            @if ($user->avatar)
                <div class="profile-avatar" role="img" aria-label="{{ $user->name }}" style="overflow:hidden"><img src="{{ asset('storage/'.$user->avatar) }}" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit;display:block"></div>
            @else
                <div class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}</div>
            @endif
            <div class="profile-page__identity">
                <p class="home-kicker">{{ __('messages.account.profile') }}</p>
                @php($nameParts = preg_split('/\s+/', trim($user->name), 2))
                <h1>@if (isset($nameParts[1])){{ $nameParts[0] }} <em>{{ $nameParts[1] }}.</em>@else<em>{{ $nameParts[0] }}.</em>@endif</h1>
                <p>{{ __('messages.profile.member_since_banner', ['date' => $user->created_at->translatedFormat('F Y')]) }}</p>
            </div>
            <a class="home-button home-button--dark" href="{{ route('profile.edit') }}">{{ __('messages.account.edit_profile') }} <span aria-hidden="true">&#8599;</span></a>
        </div>

        <div class="profile-page__grid">
            <section class="profile-card profile-card--details" aria-labelledby="profile-details-title">
                <div class="profile-card__heading">
                    <div>
                        <p class="home-kicker">{{ __('messages.profile.about_kicker') }}</p>
                        <h2 id="profile-details-title">{{ __('messages.profile.about_title') }}</h2>
                    </div>
                    <span class="profile-card__number">01</span>
                </div>
                <dl class="profile-details">
                    <div><dt>{{ __('messages.auth.full_name') }}</dt><dd>{{ $user->name }}</dd></div>
                    <div><dt>{{ __('messages.profile.email_address') }}</dt><dd>{{ $user->email }}</dd></div>
                    <div><dt>{{ __('messages.profile.home_area') }}</dt><dd>{{ $user->area ?: __('messages.profile.not_added_yet') }}</dd></div>
                    <div><dt>{{ __('messages.profile.member_since') }}</dt><dd>{{ $user->created_at->translatedFormat('F Y') }}</dd></div>
                </dl>
            </section>

            <section class="profile-card profile-card--stats" aria-labelledby="profile-stats-title">
                <div class="profile-card__heading">
                    <div>
                        <p class="home-kicker">{{ __('messages.profile.impact_kicker') }}</p>
                        <h2 id="profile-stats-title">{{ __('messages.profile.impact_title') }}</h2>
                    </div>
                    <span class="profile-card__number">02</span>
                </div>
                <div class="profile-impact">
                    <div><strong>{{ str_pad((string) $reportsCount, 2, '0', STR_PAD_LEFT) }}</strong><span>{{ __('messages.profile.reports_shared') }}</span></div>
                    <div><strong>{{ str_pad((string) $returnedCount, 2, '0', STR_PAD_LEFT) }}</strong><span>{{ __('messages.profile.item_returned') }}</span></div>
                    <div><strong>{{ str_pad((string) $claimsSentCount, 2, '0', STR_PAD_LEFT) }}</strong><span>{{ __('messages.profile.claims_sent') }}</span></div>
                </div>
                <p class="profile-card__note"><span aria-hidden="true">&#10003;</span> {{ __('messages.profile.impact_note') }}</p>
            </section>

            <section class="profile-card profile-card--preferences" aria-labelledby="profile-preferences-title">
                <div class="profile-card__heading">
                    <div>
                        <p class="home-kicker">{{ __('messages.account.preferences') }}</p>
                        <h2 id="profile-preferences-title">{{ __('messages.profile.preferences_title') }}</h2>
                    </div>
                    <span class="profile-card__number">03</span>
                </div>
                <div class="profile-preferences">
                    <label><span><strong>{{ __('messages.account.report_updates') }}</strong><small>{{ __('messages.profile.report_updates_hint') }}</small></span><input type="checkbox" @checked($user->notify_report_updates) disabled><i></i></label>
                    <label><span><strong>{{ __('messages.account.possible_matches') }}</strong><small>{{ __('messages.profile.possible_matches_hint') }}</small></span><input type="checkbox" @checked($user->notify_possible_matches) disabled><i></i></label>
                    <label><span><strong>{{ __('messages.account.community_notes') }}</strong><small>{{ __('messages.profile.community_notes_hint') }}</small></span><input type="checkbox" @checked($user->notify_community_notes) disabled><i></i></label>
                </div>
            </section>
        </div>

        <section class="profile-page__footer" aria-labelledby="profile-footer-title">
            <div>
                <p class="home-kicker">{{ __('messages.profile.footer_kicker') }}</p>
                <h2 id="profile-footer-title">{{ __('messages.profile.footer_title') }}</h2>
            </div>
            <div class="profile-page__footer-actions">
                <a class="home-text-link" href="{{ route('my-posts') }}">{{ __('messages.profile.view_my_posts') }} <span aria-hidden="true">&#8594;</span></a>
                <a class="home-button home-button--lime" href="{{ route('items.create.found') }}">{{ __('messages.profile.report_found_item') }} <span aria-hidden="true">&#8599;</span></a>
            </div>
        </section>
    </section>
@endsection
