@extends('layouts.app')

@section('content')
	<section class="items-hero">
		<div>
			<p class="home-kicker">{{ __('messages.items_index.kicker') }}</p>
			<h1>{!! __('messages.items_index.hero_title') !!}</h1>
			<p class="items-hero__copy">{{ __('messages.items_index.hero_copy') }}</p>
		</div>
		<div class="items-hero__count" aria-label="{{ __('messages.items_index.count_aria') }}">
			<strong>128</strong>
			<span>{!! __('messages.items_index.active_reports_counting') !!}</span>
		</div>
	</section>

	<section class="items-browser" aria-labelledby="items-browser-title">
		<div class="items-browser__topline">
			<div>
				<p class="home-kicker">{{ __('messages.items_index.browser_kicker') }}</p>
				<h2 id="items-browser-title">{{ __('messages.items_index.browser_title') }}</h2>
			</div>
			<span class="items-browser__result-count" data-result-count>{{ __('messages.items_index.reports_count', ['count' => $items->total()]) }}</span>
		</div>

		<form method="GET" action="{{ route('items.index') }}" style="display:contents">
			<input type="hidden" name="type" value="{{ in_array(request('type'), ['lost', 'found'], true) ? request('type') : 'all' }}">
			<button type="submit" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden"></button>
			<div class="items-toolbar">
				<label class="items-search" for="items-search">
					<span aria-hidden="true">&#9906;</span>
					<input id="items-search" name="q" value="{{ request('q') }}" type="search" placeholder="{{ __('messages.items.search_placeholder') }}" data-items-search>
				</label>
				<div class="items-filter-group" role="group" aria-label="{{ __('messages.items_index.filter_aria') }}">
					@php
						$currentType = request('type');
						$isAll = empty($currentType) || !in_array($currentType, ['lost', 'found'], true);
					@endphp
					<button class="items-filter {{ $isAll ? 'items-filter--active' : '' }}" type="submit" name="type" value="all" data-items-filter="all">{{ __('messages.items.all') }}</button>
					<button class="items-filter {{ $currentType === 'lost' ? 'items-filter--active' : '' }}" type="submit" name="type" value="lost" data-items-filter="lost">{{ __('messages.items.lost') }}</button>
					<button class="items-filter {{ $currentType === 'found' ? 'items-filter--active' : '' }}" type="submit" name="type" value="found" data-items-filter="found">{{ __('messages.items.found') }}</button>
				</div>
				<label class="items-sort" for="items-sort">
					<span>{{ __('messages.items_index.sort_label') }}</span>
					<select id="items-sort" name="sort" onchange="this.form.submit()">
						<option value="newest" {{ request('sort') !== 'oldest' ? 'selected' : '' }}>{{ __('messages.items_index.most_recent') }}</option>
						<option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>{{ __('messages.items_index.oldest_first') }}</option>
					</select>
				</label>
			</div>
		</form>

		<div class="items-grid" data-items-grid>
			@forelse ($items as $item)
				@php
					$dateLabel = $item->date_occurred->isToday()
						? __('messages.items_index.date_today')
						: ($item->date_occurred->isYesterday()
							? __('messages.items_index.date_yesterday')
							: $item->date_occurred->translatedFormat('D, j M'));
					$image = $item->images->first() ? asset('storage/' . $item->images->first()->path) : null;
				@endphp
				<div class="items-grid__entry" data-item-status="{{ $item->type->value }}">
					<x-item-card
						title="{{ $item->title }}"
						status="{{ $item->type->value }}"
						category="{{ $item->category->display_name }}"
						location="{{ $item->location }}"
						date="{{ $dateLabel }}"
						href="{{ route('items.show', $item) }}"
						:image="$image"
					/>
				</div>
			@empty
				<div class="items-empty">
					<p>{{ __('messages.items_index.empty') }}</p>
				</div>
			@endforelse
		</div>

		{{ $items->links('pagination::default') }}

		<div class="items-browser__bottom">
			<p>{{ __('messages.items_index.showing_latest') }}</p>
			<a class="home-button home-button--dark" href="{{ route('items.create.lost') }}">{{ __('messages.nav.report_item') }} <span aria-hidden="true">&#8599;</span></a>
		</div>
	</section>
@endsection
