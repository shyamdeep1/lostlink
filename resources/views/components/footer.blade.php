<footer class="site-footer">
	<div class="site-footer__inner">
		<div class="site-footer__intro">
			<a class="site-footer__brand" href="{{ route('home') }}" aria-label="{{ __('messages.nav.lostlink_home') }}">
				<span class="site-footer__logo-wrap">
					<img class="site-footer__logo" src="{{ asset('images/website_logo.jpg') }}" alt="{{ __('messages.nav.lostlink_logo') }}">
				</span>
				<span class="site-footer__wordmark">Lost<span>Link</span></span>
			</a>
			<p>{{ __('messages.brand.tagline') }}</p>
		</div>

		<div class="site-footer__links" aria-label="{{ __('messages.footer.navigation') }}">
			<div class="site-footer__column">
				<p class="site-footer__label">{{ __('messages.footer.explore') }}</p>
				<a href="{{ route('home') }}">{{ __('messages.nav.home') }}</a>
				<a href="{{ route('about') }}">{{ __('messages.nav.about') }}</a>
				<a href="{{ route('home').'#steps-title' }}">{{ __('messages.footer.how_it_works') }}</a>
			</div>

			<div class="site-footer__column">
				<p class="site-footer__label">{{ __('messages.footer.get_involved') }}</p>
				<a href="{{ route('items.create.lost') }}">{{ __('messages.nav.report_item') }}</a>
				<a href="{{ route('login') }}">{{ __('messages.nav.sign_in') }}</a>
				<a href="{{ route('contact') }}">{{ __('messages.footer.contact_us') }}</a>
			</div>
		</div>
	</div>

	<div class="site-footer__bottom">
		<span>&copy; {{ date('Y') }} LostLink</span>
		<span>{{ __('messages.footer.worth_finding') }}</span>
	</div>
</footer>
