@extends('layouts.app')

@section('content')
    <section class="edit-profile-page">
        <div class="edit-profile-page__heading">
            <div>
                <a class="item-detail__back" href="{{ route('profile.show') }}"><span aria-hidden="true">&#8592;</span> {{ __('messages.edit_profile.back_to_profile') }}</a>
                <p class="home-kicker">{{ __('messages.edit_profile.heading_kicker') }}</p>
                <h1>{!! __('messages.edit_profile.heading_title') !!}</h1>
                <p>{{ __('messages.edit_profile.heading_copy') }}</p>
            </div>
            <div class="edit-profile-page__marker" aria-hidden="true"><strong>02</strong><span>{{ __('messages.edit_profile.of_marker') }}</span><i></i><small>{!! __('messages.edit_profile.marker_caption') !!}</small></div>
        </div>

        <form class="edit-profile-form" action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <section class="edit-profile-form__section" aria-labelledby="edit-profile-details-title">
                <div class="edit-profile-form__section-heading">
                    <div><p class="home-kicker">{{ __('messages.edit_profile.details_kicker') }}</p><h2 id="edit-profile-details-title">{{ __('messages.edit_profile.details_title') }}</h2></div>
                    <span>01</span>
                </div>
                <div class="edit-profile-avatar-row">
                    @if ($user->avatar)
                        <div class="profile-avatar" role="img" aria-label="{{ $user->name }}" style="overflow:hidden"><img src="{{ asset('storage/'.$user->avatar) }}" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit;display:block"></div>
                    @else
                        <div class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}</div>
                    @endif
                    <div><strong>{{ __('messages.edit_profile.photo_title') }}</strong><p>{{ __('messages.edit_profile.photo_copy') }}</p><label class="edit-profile-upload" for="profile-photo">{{ __('messages.edit_profile.change_photo') }} <span aria-hidden="true">&#8599;</span></label><input id="profile-photo" name="avatar" type="file" accept="image/png,image/jpeg">@error('avatar') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror</div>
                </div>
                <div class="edit-profile-form__grid">
                    <div class="edit-profile-field"><label for="profile-name">{{ __('messages.auth.full_name') }}</label><input id="profile-name" name="name" type="text" value="{{ old('name', $user->name) }}" autocomplete="name">@error('name') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror</div>
                    <div class="edit-profile-field"><label for="profile-area">{{ __('messages.profile.home_area') }}</label><input id="profile-area" name="area" type="text" value="{{ old('area', $user->area) }}" placeholder="{{ __('messages.edit_profile.area_placeholder') }}">@error('area') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror</div>
                    <div class="edit-profile-field edit-profile-field--wide"><label for="profile-email">{{ __('messages.profile.email_address') }}</label><input id="profile-email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email">@error('email') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror</div>
                </div>
            </section>

            <section class="edit-profile-form__section edit-profile-form__section--dark" aria-labelledby="edit-profile-preferences-title">
                <div class="edit-profile-form__section-heading"><div><p class="home-kicker">{{ __('messages.account.preferences') }}</p><h2 id="edit-profile-preferences-title">{{ __('messages.edit_profile.preferences_title') }}</h2></div><span>02</span></div>
                <div class="edit-profile-preferences">
                    <label><span><strong>{{ __('messages.account.report_updates') }}</strong><small>{{ __('messages.profile.report_updates_hint') }}</small></span><input type="checkbox" name="notify_report_updates" value="1" @checked(old('notify_report_updates', $user->notify_report_updates))><i></i></label>
                    <label><span><strong>{{ __('messages.account.possible_matches') }}</strong><small>{{ __('messages.profile.possible_matches_hint') }}</small></span><input type="checkbox" name="notify_possible_matches" value="1" @checked(old('notify_possible_matches', $user->notify_possible_matches))><i></i></label>
                    <label><span><strong>{{ __('messages.account.community_notes') }}</strong><small>{{ __('messages.profile.community_notes_hint') }}</small></span><input type="checkbox" name="notify_community_notes" value="1" @checked(old('notify_community_notes', $user->notify_community_notes))><i></i></label>
                    <label><span><strong>{{ __('messages.account.preferred_language') }}</strong><small>{{ __('messages.edit_profile.language_hint') }}</small></span><select name="language" aria-label="{{ __('messages.account.preferred_language') }}"><option value="en" @selected(old('language', $user->language) === 'en')>{{ __('messages.edit_profile.lang_en') }}</option><option value="hi" @selected(old('language', $user->language) === 'hi')>{{ __('messages.edit_profile.lang_hi') }}</option><option value="gu" @selected(old('language', $user->language) === 'gu')>{{ __('messages.edit_profile.lang_gu') }}</option></select></label>
                    @error('language') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
                </div>
            </section>

            <div class="edit-profile-form__actions"><a class="home-text-link" href="{{ route('profile.show') }}">{{ __('messages.actions.cancel') }} <span aria-hidden="true">&#8592;</span></a><button class="home-button home-button--dark" type="submit">{{ __('messages.actions.save_changes') }} <span aria-hidden="true">&#8599;</span></button></div>
        </form>
    </section>
@endsection
