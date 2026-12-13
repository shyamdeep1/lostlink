@extends('layouts.guest')

@section('title', __('messages.errors.account_disabled_title_tag'))

@section('content')
    <main class="account-disabled-page">
        <section class="account-disabled-card" aria-labelledby="account-disabled-title">
            <div class="account-disabled-card__signal" aria-hidden="true">
                <span class="account-disabled-card__signal-ring"></span>
                <span class="account-disabled-card__signal-mark">!</span>
            </div>
            <p class="home-kicker">{{ __('messages.errors.access_paused') }}</p>
            <h1 id="account-disabled-title">{!! __('messages.errors.account_disabled_heading') !!}</h1>
            <p class="account-disabled-card__copy">{{ __('messages.errors.account_disabled_message') }}</p>

            <div class="account-disabled-card__notice">
                <span aria-hidden="true">&#8505;</span>
                <p>{{ __('messages.errors.account_disabled_notice') }}</p>
            </div>

            <div class="account-disabled-card__actions">
                <a class="home-button home-button--dark" href="mailto:support@lostlink.test">{{ __('messages.errors.contact_support') }} <span aria-hidden="true">&#8599;</span></a>
                <a class="home-text-link" href="{{ route('home') }}">{{ __('messages.errors.return_to_home') }} <span aria-hidden="true">&#8594;</span></a>
            </div>
            <p class="account-disabled-card__reference">{{ __('messages.errors.reference_paused') }}</p>
        </section>
    </main>
@endsection
