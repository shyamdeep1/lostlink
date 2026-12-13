@extends('layouts.app')

@section('content')
	<section class="contact-hero">
		<div>
			<p class="home-kicker">{{ __('messages.contact.hero_kicker') }}</p>
			<h1>{!! __('messages.contact.hero_title') !!}</h1>
			<p class="contact-hero__copy">{{ __('messages.contact.hero_copy') }}</p>
		</div>
		<div class="contact-hero__mark" aria-hidden="true">↗</div>
	</section>

	<section class="contact-body" aria-labelledby="contact-form-title">
		<div class="contact-details">
			<p class="home-kicker">{{ __('messages.contact.say_hello') }}</p>
			<h2>{{ __('messages.contact.real_person') }}</h2>
			<p>{{ __('messages.contact.intro_copy') }}</p>
			<a class="contact-email" href="mailto:hello@lostlink.test">hello@lostlink.test <span aria-hidden="true">&#8599;</span></a>
			<div class="contact-note">
				<span>01</span>
				<p>{{ __('messages.contact.reply_note') }}</p>
			</div>
		</div>

		@if (session('status'))
			<p style="color:#067647;font-size:.875rem;margin:0 0 1rem">{{ session('status') }}</p>
		@endif
		<form class="contact-form" method="POST" action="{{ route('contact.store') }}">
			@csrf
			<p class="home-kicker" id="contact-form-title">{{ __('messages.contact.send_a_note') }}</p>
			<label for="contact-name">{{ __('messages.contact.your_name') }}</label>
			<input id="contact-name" name="name" type="text" value="{{ old('name', auth()->user()?->name) }}" placeholder="Jane Smith">
			@error('name')
				<p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
			@enderror
			<label for="contact-email">{{ __('messages.auth.email') }}</label>
			<input id="contact-email" name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" placeholder="jane@example.com">
			@error('email')
				<p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
			@enderror
			<label for="contact-message">{{ __('messages.contact.what_on_mind') }}</label>
			<textarea id="contact-message" name="message" rows="5" placeholder="{{ __('messages.contact.tell_us_more') }}">{{ old('message') }}</textarea>
			@error('message')
				<p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p>
			@enderror
			<button class="home-button home-button--dark" type="submit">{{ __('messages.contact.send_message') }} <span aria-hidden="true">&#8599;</span></button>
		</form>
	</section>
@endsection
