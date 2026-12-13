<div class="chat-widget" data-chat-widget>
	<button class="chat-widget__launcher" type="button" aria-expanded="false" aria-controls="chat-panel">
		<span class="chat-widget__launcher-icon" aria-hidden="true">&#9993;</span>
		<span class="chat-widget__launcher-label">{{ __('messages.chat.need_help') }}</span>
		<span class="chat-widget__launcher-close" aria-hidden="true">&#10005;</span>
	</button>

	<section class="chat-widget__panel" id="chat-panel" aria-label="{{ __('messages.chat.panel_label') }}" hidden>
		<header class="chat-widget__header">
			<div class="chat-widget__avatar" aria-hidden="true">L</div>
			<div>
				<p class="chat-widget__eyebrow">{{ __('messages.chat.support') }}</p>
				<h2>{{ __('messages.chat.how_can_we_help') }}</h2>
			</div>
			<span class="chat-widget__online"><i></i>{{ __('messages.chat.online') }}</span>
		</header>

		<div class="chat-widget__messages" data-chat-messages aria-live="polite">
			<p class="chat-widget__date">{{ __('messages.chat.today') }}</p>
			<div class="chat-widget__message chat-widget__message--received">
				<p>{{ __('messages.chat.welcome_message_1') }}</p>
				<time>{{ __('messages.chat.just_now') }}</time>
			</div>
			<div class="chat-widget__message chat-widget__message--received">
				<p>{{ __('messages.chat.welcome_message_2') }}</p>
				<time>{{ __('messages.chat.just_now') }}</time>
			</div>
		</div>

		<form class="chat-widget__form" data-chat-form>
			<label class="sr-only" for="chat-message">{{ __('messages.chat.write_a_message') }}</label>
			<input id="chat-message" type="text" placeholder="{{ __('messages.chat.write_message') }}" autocomplete="off" data-chat-input>
			<button type="submit" aria-label="{{ __('messages.chat.send_message') }}">&#8593;</button>
		</form>
		<div class="chat-widget__footer-links"><p class="chat-widget__note">{{ __('messages.chat.frontend_preview') }}</p><span><a href="{{ route('chat.group') }}">{{ __('messages.chat.open_full_chat') }} <span aria-hidden="true">&#8594;</span></a><a href="{{ route('chat.direct') }}">{{ __('messages.chat.message_reporter') }} <span aria-hidden="true">&#8594;</span></a></span></div>
	</section>
</div>

<script>
	(() => {
		const widget = document.querySelector('[data-chat-widget]');
		if (!widget) return;

		const launcher = widget.querySelector('.chat-widget__launcher');
		const panel = widget.querySelector('.chat-widget__panel');
		const form = widget.querySelector('[data-chat-form]');
		const input = widget.querySelector('[data-chat-input]');
		const messages = widget.querySelector('[data-chat-messages]');

		launcher.addEventListener('click', () => {
			const isOpen = launcher.getAttribute('aria-expanded') === 'true';
			launcher.setAttribute('aria-expanded', String(!isOpen));
			panel.hidden = isOpen;
			if (!isOpen) input.focus();
		});

		form.addEventListener('submit', (event) => {
			event.preventDefault();
			const message = input.value.trim();
			if (!message) return;

			const item = document.createElement('div');
			item.className = 'chat-widget__message chat-widget__message--sent';
			item.innerHTML = `<p></p><time></time>`;
			item.querySelector('p').textContent = message;
			item.querySelector('time').textContent = {{ \Illuminate\Support\Js::from(__('messages.chat.just_now')) }};
			messages.appendChild(item);
			input.value = '';
			messages.scrollTop = messages.scrollHeight;
		});

		document.addEventListener('click', (event) => {
			if (!widget.contains(event.target)) {
				launcher.setAttribute('aria-expanded', 'false');
				panel.hidden = true;
			}
		});
	})();
</script>
