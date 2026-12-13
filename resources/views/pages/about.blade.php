@extends('layouts.app')

@section('content')
	<section class="story-hero">
		<div class="story-hero__content">
			<p class="home-kicker">{{ __('messages.about.hero_kicker') }}</p>
			<h1>{!! __('messages.about.hero_title') !!}</h1>
			<p class="story-hero__copy">{{ __('messages.about.hero_copy') }}</p>
		</div>
		<div class="story-hero__stamp" aria-hidden="true">
			<span>{{ __('messages.about.stamp_found') }}</span>
			<strong>{{ __('messages.about.stamp_with_help') }}</strong>
			<small>{{ __('messages.about.stamp_since_day_one') }}</small>
		</div>
	</section>

	<section class="story-intro" aria-labelledby="story-intro-title">
		<p class="home-kicker">{{ __('messages.about.intro_kicker') }}</p>
		<div class="story-intro__grid">
			<h2 id="story-intro-title">{{ __('messages.about.intro_title') }}</h2>
			<div>
				<p>{{ __('messages.about.intro_p1') }}</p>
				<p>{{ __('messages.about.intro_p2') }}</p>
			</div>
		</div>
	</section>

	<section class="story-values" aria-labelledby="values-title">
		<div class="story-values__heading">
			<p class="home-kicker">{{ __('messages.about.values_kicker') }}</p>
			<h2 id="values-title">{{ __('messages.about.values_title') }}</h2>
		</div>
		<div class="story-values__grid">
			<article>
				<span>01</span>
				<h3>{{ __('messages.about.value_1_title') }}</h3>
				<p>{{ __('messages.about.value_1_desc') }}</p>
			</article>
			<article>
				<span>02</span>
				<h3>{{ __('messages.about.value_2_title') }}</h3>
				<p>{{ __('messages.about.value_2_desc') }}</p>
			</article>
			<article>
				<span>03</span>
				<h3>{{ __('messages.about.value_3_title') }}</h3>
				<p>{{ __('messages.about.value_3_desc') }}</p>
			</article>
		</div>
	</section>

	<section class="story-cta">
		<div>
			<p class="home-kicker">{{ __('messages.about.cta_kicker') }}</p>
			<h2>{{ __('messages.about.cta_title') }}</h2>
		</div>
		<a class="home-button home-button--lime" href="{{ route('items.create.lost') }}">{{ __('messages.nav.report_item') }} <span aria-hidden="true">&#8599;</span></a>
	</section>
@endsection
