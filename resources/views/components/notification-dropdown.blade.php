<div class="notification-dropdown" data-notification-dropdown>
	<button class="notification-dropdown__toggle" type="button" aria-expanded="false" aria-controls="notification-menu" aria-label="{{ __('messages.nav.notifications') }}">
		<span class="notification-dropdown__bell" aria-hidden="true">&#128276;</span>
		@if ($unreadCount > 0)
			<span class="notification-dropdown__badge" data-notification-count>{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
		@endif
	</button>

	<div class="notification-dropdown__menu" id="notification-menu" hidden>
		<div class="notification-dropdown__header">
			<div>
				<p class="notification-dropdown__eyebrow">{{ __('messages.notifications.eyebrow') }}</p>
				<h2>{{ __('messages.nav.notifications') }}</h2>
			</div>
			@if ($unreadCount > 0)
				<form method="POST" action="{{ route('notifications.read-all') }}" style="margin:0">
					@csrf
					<button class="notification-dropdown__read-all" type="submit">{{ __('messages.notifications.mark_all_read') }}</button>
				</form>
			@endif
		</div>

		<div class="notification-dropdown__list">
			@forelse ($notifications as $notification)
				@php
					$isDecision = $notification->type === \App\Notifications\ClaimStatusChanged::class;
					$approved = $isDecision && ($notification->data['status'] ?? null) === 'approved';
				@endphp
				<a class="notification-dropdown__item {{ $notification->read_at === null ? 'notification-dropdown__item--unread' : '' }}" href="{{ route('notifications.open', $notification->id) }}">
					<span class="notification-dropdown__icon" aria-hidden="true">{{ $isDecision ? ($approved ? "\u{2713}" : "\u{2715}") : "\u{2197}" }}</span>
					<span class="notification-dropdown__content"><strong>{{ $isDecision ? ($approved ? __('messages.notifications.claim_approved') : __('messages.notifications.claim_rejected')) : __('messages.notifications.claim_received') }}</strong><small>{{ $notification->data['item_title'] }} · {{ $notification->created_at->diffForHumans() }}</small></span>
					@if ($notification->read_at === null)<span class="notification-dropdown__dot" aria-hidden="true"></span>@endif
				</a>
			@empty
				<p style="margin:0;padding:1rem;color:#667085;font-size:.875rem">{{ __('messages.notifications.empty') }}</p>
			@endforelse
		</div>

		<div class="notification-dropdown__footer">
			<a href="#">{{ __('messages.notifications.view_all_activity') }} <span aria-hidden="true">&#8594;</span></a>
		</div>
	</div>
</div>

<script>
	(() => {
		const dropdown = document.querySelector('[data-notification-dropdown]');
		if (!dropdown) return;

		const toggle = dropdown.querySelector('.notification-dropdown__toggle');
		const menu = dropdown.querySelector('.notification-dropdown__menu');

		const closeMenu = () => {
			toggle.setAttribute('aria-expanded', 'false');
			menu.hidden = true;
		};

		toggle.addEventListener('click', () => {
			const isOpen = toggle.getAttribute('aria-expanded') === 'true';
			toggle.setAttribute('aria-expanded', String(!isOpen));
			menu.hidden = isOpen;
		});

		document.addEventListener('click', (event) => {
			if (!dropdown.contains(event.target)) closeMenu();
		});
	})();
</script>
