@extends('layouts.guest')

@section('title', __('messages.forgot_password.page_title'))

@section('content')
	<section class="recovery-page">
		<div class="recovery-page__intro">
			<p class="home-kicker">{{ __('messages.forgot_password.kicker') }}</p>
			<h1>{!! __('messages.forgot_password.hero_title') !!}</h1>
			<p class="recovery-page__copy">{{ __('messages.forgot_password.hero_copy') }}</p>

			<div class="recovery-page__marker" aria-hidden="true">
				<span>01</span>
				<i></i>
				<strong>{!! __('messages.forgot_password.marker') !!}</strong>
			</div>
		</div>

		<div class="recovery-card">
			<div class="recovery-card__heading">
				<p class="home-kicker">{{ __('messages.forgot_password.heading_kicker') }}</p>
				<h2>{{ __('messages.forgot_password.heading_title') }}</h2>
				<p>{{ __('messages.auth.password_reset_note') }}</p>
			</div>

			@if (session('status'))
				<p style="color:#067647;font-size:.875rem;margin:0 0 1rem">{{ session('status') }}</p>
			@endif

			<form class="recovery-form" method="POST" action="{{ route('password.email') }}">
				@csrf
				<label for="recovery-email">{{ __('messages.auth.email') }}</label>
				<input id="recovery-email" name="email" type="email" value="{{ old('email') }}" placeholder="jane@example.com" autocomplete="email">
				@error('email')
					<p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
				@enderror

				<button class="home-button home-button--dark" type="submit">{{ __('messages.auth.send_reset_link') }} <span aria-hidden="true">&#8599;</span></button>
			</form>

			<p class="recovery-card__back"><a href="{{ route('login') }}"><span aria-hidden="true">&#8592;</span> {{ __('messages.forgot_password.back_to_sign_in') }}</a></p>
		</div>
	</section>
@endsection
