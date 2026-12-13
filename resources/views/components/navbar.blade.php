<nav class="site-nav" aria-label="{{ __('messages.nav.primary_navigation') }}">
	<div class="site-nav__inner">
		<a class="site-nav__brand" href="{{ route('home') }}" aria-label="{{ __('messages.nav.lostlink_home') }}">
			<span class="site-nav__logo-wrap">
				<img class="site-nav__logo" src="{{ asset('images/website_logo.jpg') }}" alt="{{ __('messages.nav.lostlink_logo') }}">
			</span>
			<span class="site-nav__wordmark">Lost<span>Link</span></span>
		</a>

		<button class="site-nav__toggle" type="button" aria-expanded="false" aria-controls="site-nav-menu">
			<span class="site-nav__toggle-line"></span>
			<span class="site-nav__toggle-line"></span>
			<span class="site-nav__toggle-line"></span>
			<span class="sr-only">{{ __('messages.nav.toggle_navigation') }}</span>
		</button>

		<div class="site-nav__menu" id="site-nav-menu">
			<div class="site-nav__links">
				@guest
					<a class="site-nav__link {{ request()->routeIs('home') ? 'site-nav__link--active' : '' }}" href="{{ route('home') }}">{{ __('messages.nav.home') }}</a>
					<a class="site-nav__link {{ request()->routeIs('items.index') ? 'site-nav__link--active' : '' }}" href="{{ route('items.index') }}">{{ __('messages.nav.browse_items') }}</a>
					<a class="site-nav__link {{ request()->routeIs('about') ? 'site-nav__link--active' : '' }}" href="{{ route('about') }}">{{ __('messages.nav.about') }}</a>
					<a class="site-nav__link {{ request()->routeIs('contact') ? 'site-nav__link--active' : '' }}" href="{{ route('contact') }}">{{ __('messages.nav.contact') }}</a>
				@else
					@if (auth()->user()->isAdmin())
						<a class="site-nav__link {{ request()->routeIs('admin.dashboard') ? 'site-nav__link--active' : '' }}" href="{{ route('admin.dashboard') }}">{{ __('messages.nav.admin_dashboard') }}</a>
						<a class="site-nav__link {{ request()->routeIs('admin.users.index') ? 'site-nav__link--active' : '' }}" href="{{ route('admin.users.index') }}">{{ __('messages.admin.users') }}</a>
						<a class="site-nav__link {{ request()->routeIs('admin.posts.index') ? 'site-nav__link--active' : '' }}" href="{{ route('admin.posts.index') }}">{{ __('messages.admin.posts') }}</a>
						<a class="site-nav__link {{ request()->routeIs('items.index') ? 'site-nav__link--active' : '' }}" href="{{ route('items.index') }}">{{ __('messages.nav.browse_site') }}</a>
					@else
						<a class="site-nav__link {{ request()->routeIs('home') ? 'site-nav__link--active' : '' }}" href="{{ route('home') }}">{{ __('messages.nav.home') }}</a>
						<a class="site-nav__link {{ request()->routeIs('items.index') ? 'site-nav__link--active' : '' }}" href="{{ route('items.index') }}">{{ __('messages.nav.browse_items') }}</a>
						<a class="site-nav__link {{ request()->routeIs('dashboard') ? 'site-nav__link--active' : '' }}" href="{{ route('dashboard') }}">{{ __('messages.account.dashboard') }}</a>
						<a class="site-nav__link {{ request()->routeIs('my-posts') ? 'site-nav__link--active' : '' }}" href="{{ route('my-posts') }}">{{ __('messages.account.my_posts') }}</a>
						<a class="site-nav__link {{ request()->routeIs('claims.mine') ? 'site-nav__link--active' : '' }}" href="{{ route('claims.mine') }}">{{ __('messages.nav.my_claims') }}</a>
						<a class="site-nav__link {{ request()->routeIs('chat.group') ? 'site-nav__link--active' : '' }}" href="{{ route('chat.group') }}">{{ __('messages.nav.group_chat') }}</a>
					@endif
				@endguest
			</div>

			<div class="site-nav__actions">
				<x-language-switcher />
				@auth
					<x-notification-dropdown />
				@endauth
				@guest
					<a class="site-nav__signin {{ request()->routeIs('login') ? 'site-nav__link--active' : '' }}" href="{{ route('login') }}">{{ __('messages.nav.sign_in') }}</a>
					<a class="site-nav__link {{ request()->routeIs('register') ? 'site-nav__link--active' : '' }}" href="{{ route('register') }}">{{ __('messages.nav.register') }}</a>
					<a class="site-nav__cta" href="{{ route('items.create.lost') }}">
						<span>{{ __('messages.nav.report_item') }}</span>
						<span class="site-nav__cta-arrow" aria-hidden="true">&#8599;</span>
					</a>
				@else
					@if (!auth()->user()->isAdmin())
						<a class="site-nav__cta" href="{{ route('items.create.lost') }}">
							<span>{{ __('messages.nav.report_item') }}</span>
							<span class="site-nav__cta-arrow" aria-hidden="true">&#8599;</span>
						</a>
					@endif
					<a class="site-nav__link {{ request()->routeIs('profile.show') ? 'site-nav__link--active' : '' }}" href="{{ route('profile.show') }}">{{ auth()->user()->name }}</a>
					<form method="POST" action="{{ route('logout') }}" style="margin: 0;">
						@csrf
						<button class="site-nav__link" type="submit" style="border: 0; background: transparent; cursor: pointer;">{{ __('messages.nav.logout') }}</button>
					</form>
				@endguest
			</div>
		</div>
	</div>
</nav>

<script>
	(() => {
		const toggle = document.querySelector('.site-nav__toggle');
		const menu = document.querySelector('#site-nav-menu');

		if (!toggle || !menu) return;

		toggle.addEventListener('click', () => {
			const isOpen = toggle.getAttribute('aria-expanded') === 'true';
			toggle.setAttribute('aria-expanded', String(!isOpen));
			menu.classList.toggle('site-nav__menu--open', !isOpen);
		});
	})();
</script>
