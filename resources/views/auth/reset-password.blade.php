@extends('layouts.guest')

@section('title', __('messages.reset_password.kicker'))

@section('content')
	<section class="login-page">
		<div class="login-page__intro">
			<p class="home-kicker">{{ __('messages.reset_password.kicker') }}</p>
			<h1>{!! __('messages.reset_password.title') !!}</h1>
			<p class="login-page__copy">{{ __('messages.reset_password.copy') }}</p>

			<div class="login-page__signal" aria-hidden="true">
				<span class="login-page__signal-dot"></span>
				<span class="login-page__signal-line"></span>
				<span class="login-page__signal-dot login-page__signal-dot--end"></span>
				<strong>{!! __('messages.login.tag') !!}</strong>
			</div>
		</div>

		<div class="login-card">
			<div class="login-card__heading">
				<p class="home-kicker">{{ __('messages.reset_password.kicker') }}</p>
				<h2>{!! __('messages.reset_password.title') !!}</h2>
				<p>{{ __('messages.reset_password.copy') }}</p>
			</div>

			<form class="login-form" method="POST" action="{{ route('password.update') }}">
				@csrf
				<input type="hidden" name="token" value="{{ $token }}">

				<label for="reset-email">{{ __('messages.auth.email') }}</label>
				<input id="reset-email" name="email" type="email" value="{{ old('email', $email) }}" readonly autocomplete="email">
				@error('email')
					<p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
				@enderror

				<label for="reset-password">{{ __('messages.reset_password.password_label') }}</label>
				<input id="reset-password" name="password" type="password" autocomplete="new-password" required>
				@error('password')
					<p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
				@enderror

				<button class="home-button home-button--dark" type="submit">{{ __('messages.reset_password.submit') }} <span aria-hidden="true">&#8599;</span></button>
			</form>

			<p class="login-card__register"><a href="{{ route('login') }}"><span aria-hidden="true">&#8592;</span> {{ __('messages.forgot_password.back_to_sign_in') }}</a></p>
		</div>
	</section>
@endsection
