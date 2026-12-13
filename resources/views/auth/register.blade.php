@extends('layouts.guest')

@section('title', __('messages.register.title'))

@section('content')
	<section class="register-page">
		<div class="register-page__intro">
			<p class="home-kicker">{{ __('messages.register.kicker') }}</p>
			<h1>{!! __('messages.register.hero_title') !!}</h1>
			<p class="register-page__copy">{{ __('messages.register.hero_copy') }}</p>

			<div class="register-page__quote">
				<span aria-hidden="true">“</span>
				<p>{{ __('messages.register.quote') }}</p>
			</div>
		</div>

		<div class="register-card">
			<div class="register-card__heading">
				<p class="home-kicker">{{ __('messages.auth.create_account_title') }}</p>
				<h2>{{ __('messages.register.welcome_title') }}</h2>
				<p>{{ __('messages.register.takes_a_minute') }}</p>
			</div>

			<form class="register-form" method="POST" action="{{ route('register.store') }}">
				@csrf
				<label for="register-name">{{ __('messages.auth.full_name') }}</label>
				<input id="register-name" name="name" type="text" value="{{ old('name') }}" placeholder="Jane Smith" autocomplete="name">
				@error('name')
					<p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
				@enderror

				<label for="register-email">{{ __('messages.auth.email') }}</label>
				<input id="register-email" name="email" type="email" value="{{ old('email') }}" placeholder="jane@example.com" autocomplete="email">
				@error('email')
					<p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
				@enderror

				<label for="register-password">{{ __('messages.auth.create_password') }}</label>
				<input id="register-password" name="password" type="password" placeholder="{{ __('messages.register.password_placeholder') }}" autocomplete="new-password">
				@error('password')
					<p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
				@enderror

				<button class="home-button home-button--dark" type="submit">{{ __('messages.register.create_account_button') }} <span aria-hidden="true">&#8599;</span></button>
			</form>

			<p class="register-card__signin">{{ __('messages.auth.already_have_account') }} <a href="{{ route('login') }}">{{ __('messages.nav.sign_in') }} <span aria-hidden="true">&#8594;</span></a></p>
		</div>
	</section>
@endsection
