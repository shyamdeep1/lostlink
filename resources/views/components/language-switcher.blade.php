@php $labels = ['en' => 'English', 'hi' => 'हिन्दी', 'gu' => 'ગુજરાતી']; $current = app()->getLocale(); @endphp
<div class="language-switcher" data-language-switcher>
	<button class="language-switcher__button" type="button" aria-expanded="false" aria-controls="language-switcher-menu">
		<span class="language-switcher__globe" aria-hidden="true">&#9673;</span>
		<span data-language-current>{{ $labels[$current] ?? 'English' }}</span>
		<span class="language-switcher__chevron" aria-hidden="true">&#8595;</span>
	</button>

	<div class="language-switcher__menu" id="language-switcher-menu" role="menu" hidden>
		<form method="POST" action="{{ route('language.switch') }}" style="margin:0">
			@csrf
			<button type="submit" name="locale" value="en" role="menuitem" data-language="en" data-language-label="English" aria-pressed="{{ $current === 'en' ? 'true' : 'false' }}">English</button>
			<button type="submit" name="locale" value="hi" role="menuitem" data-language="hi" data-language-label="हिन्दी" aria-pressed="{{ $current === 'hi' ? 'true' : 'false' }}">हिन्दी</button>
			<button type="submit" name="locale" value="gu" role="menuitem" data-language="gu" data-language-label="ગુજરાતી" aria-pressed="{{ $current === 'gu' ? 'true' : 'false' }}">ગુજરાતી</button>
		</form>
	</div>
</div>

<script>
	(() => {
		const switcher = document.querySelector('[data-language-switcher]');
		if (!switcher) return;

		const button = switcher.querySelector('.language-switcher__button');
		const menu = switcher.querySelector('.language-switcher__menu');

		const closeMenu = () => {
			button.setAttribute('aria-expanded', 'false');
			menu.hidden = true;
		};

		button.addEventListener('click', () => {
			const isOpen = button.getAttribute('aria-expanded') === 'true';
			button.setAttribute('aria-expanded', String(!isOpen));
			menu.hidden = isOpen;
		});

		document.addEventListener('click', (event) => {
			if (!switcher.contains(event.target)) closeMenu();
		});
	})();
</script>
