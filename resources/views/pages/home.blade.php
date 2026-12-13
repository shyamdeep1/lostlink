@extends('layouts.app')

@section('content')
    <section class="home-hero">
        <div class="home-hero__content">
            <p class="home-kicker">{{ __('messages.home.hero_kicker') }}</p>
            <h1>{!! __('messages.home.hero_title') !!}</h1>
            <p class="home-hero__copy">{{ __('messages.home.hero_copy') }}</p>
            <div class="home-hero__actions">
                <a class="home-button home-button--dark" href="{{ route('items.create.lost') }}">{{ __('messages.home.report_lost_item') }} <span aria-hidden="true">&#8599;</span></a>
                <a class="home-text-link" href="{{ route('home').'#steps-title' }}">{{ __('messages.home.see_how_it_works') }} <span aria-hidden="true">&#8594;</span></a>
            </div>
        </div>

        <div class="home-hero__visual" aria-label="{{ __('messages.home.visual_aria') }}">
            <div class="home-hero__orb home-hero__orb--large"></div>
            <div class="home-hero__orb home-hero__orb--small"></div>
            <span class="home-hero__pin home-hero__pin--one">&#9679;</span>
            <span class="home-hero__pin home-hero__pin--two">&#9679;</span>
            <span class="home-hero__line home-hero__line--one"></span>
            <span class="home-hero__line home-hero__line--two"></span>
            <div class="home-hero__note">
                <span class="home-hero__note-icon">&#10003;</span>
                <span><strong>{{ __('messages.home.connection_made') }}</strong><small>{{ __('messages.home.good_things') }}</small></span>
            </div>
            <div class="home-hero__tag">{!! __('messages.home.tag_keep_looking') !!}</div>
        </div>
    </section>

    <section class="home-discovery" aria-labelledby="discovery-title">
        <div class="home-section-heading">
            <p class="home-kicker">{{ __('messages.home.discovery_kicker') }}</p>
            <h2 id="discovery-title">{{ __('messages.home.discovery_title') }}</h2>
        </div>
        <div class="home-discovery__panel">
            <form method="GET" action="{{ route('items.index') }}" role="search" style="display:contents">
                <label class="home-search" for="item-search">
                    <span aria-hidden="true">&#9906;</span>
                    <input id="item-search" name="q" type="text" maxlength="100" placeholder="{{ __('messages.home.search_placeholder') }}">
                </label>
            </form>
            <a class="home-button home-button--lime" href="{{ route('items.index') }}">{{ __('messages.actions.browse_reports') }} <span aria-hidden="true">&#8599;</span></a>
        </div>
    </section>

    <section class="home-proof" aria-label="{{ __('messages.home.proof_aria') }}">
        <div><strong>01</strong><span>{{ __('messages.home.proof_one') }}</span></div>
        <div><strong>24/7</strong><span>{{ __('messages.home.proof_two') }}</span></div>
        <div><strong>100%</strong><span>{{ __('messages.home.proof_three') }}</span></div>
    </section>

    <section class="home-steps" aria-labelledby="steps-title">
        <div class="home-section-heading home-section-heading--wide">
            <p class="home-kicker">{{ __('messages.home.steps_kicker') }}</p>
            <h2 id="steps-title">{{ __('messages.home.steps_title') }}</h2>
        </div>
        <div class="home-steps__grid">
            <article class="home-step">
                <span class="home-step__number">01</span>
                <h3>{{ __('messages.home.step_1_title') }}</h3>
                <p>{{ __('messages.home.step_1_desc') }}</p>
            </article>
            <article class="home-step">
                <span class="home-step__number">02</span>
                <h3>{{ __('messages.home.step_2_title') }}</h3>
                <p>{{ __('messages.home.step_2_desc') }}</p>
            </article>
            <article class="home-step">
                <span class="home-step__number">03</span>
                <h3>{{ __('messages.home.step_3_title') }}</h3>
                <p>{{ __('messages.home.step_3_desc') }}</p>
            </article>
        </div>
    </section>
@endsection