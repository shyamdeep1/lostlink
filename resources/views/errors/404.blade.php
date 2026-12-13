@extends('layouts.app')

@section('title', __('messages.errors.not_found_title_tag'))

@section('content')
    <main class="not-found-page">
        <section class="not-found-card" aria-labelledby="not-found-title">
            <div class="not-found-card__number" aria-hidden="true"><span>4</span><strong>0</strong><span>4</span></div>
            <p class="home-kicker">{{ __('messages.errors.wrong_turn') }}</p>
            <h1 id="not-found-title">{!! __('messages.errors.not_found_heading') !!}</h1>
            <p class="not-found-card__copy">{{ __('messages.errors.not_found_copy') }}</p>

            <div class="not-found-card__path" aria-hidden="true">
                <span class="not-found-card__path-dot"></span>
                <span class="not-found-card__path-line"></span>
                <span class="not-found-card__path-dot not-found-card__path-dot--end"></span>
            </div>

            <div class="not-found-card__actions">
                <a class="home-button home-button--dark" href="{{ route('home') }}">{{ __('messages.actions.back_home') }} <span aria-hidden="true">&#8599;</span></a>
                <a class="home-text-link" href="{{ route('items.index') }}">{{ __('messages.actions.browse_reports') }} <span aria-hidden="true">&#8594;</span></a>
            </div>
            <p class="not-found-card__reference">{{ __('messages.errors.error_404') }}</p>
        </section>
    </main>
@endsection
