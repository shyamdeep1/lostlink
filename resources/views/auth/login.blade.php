@extends('layouts.guest')

@section('title', __('messages.login.title'))

@section('content')
	<section class="login-page">
		<div class="login-page__intro">
			<p class="home-kicker">{{ __('messages.login.kicker') }}</p>
			<h1>{!! __('messages.login.hero_title') !!}</h1>
			<p class="login-page__copy">{{ __('messages.login.hero_copy') }}</p>

			<div class="login-page__signal" aria-hidden="true">
				<span class="login-page__signal-dot"></span>
				<span class="login-page__signal-line"></span>
				<span class="login-page__signal-dot login-page__signal-dot--end"></span>
				<strong>{!! __('messages.login.tag') !!}</strong>
			</div>
		</div>

		<div class="login-card">
			<div class="login-card__heading">
				<p class="home-kicker">{{ __('messages.nav.sign_in') }}</p>
				<h2>{{ __('messages.auth.welcome_back') }}</h2>
				<p>{{ __('messages.login.subtitle') }}</p>
			</div>

			@if (session('status'))
				<p style="color:#067647;font-size:.875rem;margin:0 0 1rem">{{ session('status') }}</p>
			@endif

			<form class="login-form" method="POST" action="{{ route('login.store') }}">
				@csrf
				<label for="login-email">{{ __('messages.auth.email') }}</label>
				<input id="login-email" name="email" type="email" value="{{ old('email') }}" placeholder="jane@example.com" autocomplete="email">
				@error('email')
					<p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
				@enderror

				<div class="login-form__password-label">
					<label for="login-password">{{ __('messages.auth.password') }}</label>
					<a href="{{ route('password.request') }}">{{ __('messages.auth.forgot_password') }}</a>
				</div>
				<input id="login-password" name="password" type="password" placeholder="{{ __('messages.login.enter_password') }}" autocomplete="current-password">
				@error('password')
					<p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
				@enderror

				<label class="login-form__check" for="login-remember">
					<input id="login-remember" name="remember" type="checkbox">
					<span>{{ __('messages.auth.remember_me') }}</span>
				</label>

				<button class="home-button home-button--dark" type="submit">{{ __('messages.nav.sign_in') }} <span aria-hidden="true">&#8599;</span></button>
			</form>

			<p class="login-card__register">{{ __('messages.auth.new_to_lostlink') }} <a href="{{ route('register') }}">{{ __('messages.auth.create_account') }} <span aria-hidden="true">&#8594;</span></a></p>
		</div>
	</section>
@endsection
