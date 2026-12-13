@extends('layouts.app')

@section('content')
    <section class="report-hero">
        <div>
            <p class="home-kicker">{{ __('messages.edit_item.hero_kicker') }}</p>
            <h1>{!! __('messages.edit_item.hero_title') !!}</h1>
            <p class="report-hero__copy">{{ __('messages.edit_item.hero_copy') }}</p>
        </div>
        <div class="report-hero__step" aria-label="{{ __('messages.create_item.report_progress_aria') }}">
            <strong>01</strong>
            <span>{{ __('messages.create_item.of_steps') }}</span>
            <i></i>
            <small>{!! __('messages.edit_item.step_tip') !!}</small>
        </div>
    </section>

    <section class="report-form-section" aria-labelledby="report-form-title">
        <div class="report-form-intro">
            <p class="home-kicker">{{ __('messages.edit_item.form_kicker') }}</p>
            <h2 id="report-form-title">{{ __('messages.edit_item.form_title') }}</h2>
            <p>{{ __('messages.edit_item.preview_note') }}</p>
            <div class="report-form-intro__tip">
                <span aria-hidden="true">&#10003;</span>
                <p><strong>{{ __('messages.create_item.helpful_detail') }}</strong><br>{{ __('messages.edit_item.tip_body') }}</p>
            </div>
        </div>

        <form class="report-form" action="{{ route('items.update', $item) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="report-form__progress" aria-label="{{ __('messages.create_item.form_progress_aria') }}">
                <span class="report-form__progress--active">{{ __('messages.create_item.step_1_label') }}</span>
                <span>{{ __('messages.create_item.step_2_label') }}</span>
                <span>{{ __('messages.create_item.step_3_label') }}</span>
            </div>

            <div class="report-form__field-group">
                <label for="edit-item-name">{{ $item->type === \App\Enums\ItemType::Found ? __('messages.items.what_found') : __('messages.items.what_lost') }}</label>
                <input id="edit-item-name" name="title" type="text" value="{{ old('title', $item->title) }}" placeholder="{{ __('messages.create_item.lost_title_placeholder') }}">
                @error('title') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
            </div>

            <div class="report-form__two-col">
                <div class="report-form__field-group">
                    <label for="edit-item-category">{{ __('messages.items.category') }}</label>
                    <select id="edit-item-category" name="category_id">
                        <option value="" disabled>{{ __('messages.items.choose_category') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $item->category_id) === $category->id)>{{ $category->display_name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
                </div>
                <div class="report-form__field-group">
                    <label for="edit-item-date">{{ $item->type === \App\Enums\ItemType::Found ? __('messages.items.found_date') : __('messages.items.lost_date') }}</label>
                    <input id="edit-item-date" name="date_occurred" type="date" value="{{ old('date_occurred', $item->date_occurred->format('Y-m-d')) }}">
                    @error('date_occurred') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="report-form__field-group">
                <label for="edit-item-place">{{ $item->type === \App\Enums\ItemType::Found ? __('messages.items.location_found') : __('messages.items.location_lost') }}</label>
                <input id="edit-item-place" name="location" type="text" value="{{ old('location', $item->location) }}" placeholder="{{ __('messages.create_item.lost_location_placeholder') }}">
                @error('location') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
            </div>

            <div class="report-form__field-group">
                <label for="edit-item-description">{{ $item->type === \App\Enums\ItemType::Found ? __('messages.items.description_found') : __('messages.items.description_lost') }}</label>
                <textarea id="edit-item-description" name="description" rows="4" placeholder="{{ __('messages.create_item.lost_desc_placeholder') }}">{{ old('description', $item->description) }}</textarea>
                @error('description') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
            </div>

            @if ($item->images->isNotEmpty())
                <div class="report-form__field-group">
                    <span style="display:block;font-size:.875rem;margin-bottom:.35rem;color:#475467">{{ __('messages.edit_item.current_photo') }}</span>
                    <img src="{{ asset('storage/' . $item->images->first()->path) }}" alt="{{ $item->title }}" style="max-width:180px;border-radius:10px;border:1px solid #e4e7ec">
                </div>
            @endif

            <div class="report-form__upload">
                <label for="edit-item-image">
                    <span class="report-form__upload-icon" aria-hidden="true">&#43;</span>
                    <span><strong>{{ __('messages.edit_item.replace_photo') }}</strong><small>{{ __('messages.create_item.upload_subtitle') }}</small></span>
                </label>
                <input id="edit-item-image" name="image" type="file" accept="image/png,image/jpeg">
                @error('image') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
            </div>

            <div class="report-form__actions">
                <a class="home-text-link" href="{{ route('items.show', $item) }}">{{ __('messages.edit_item.back_to_report') }} <span aria-hidden="true">&#8592;</span></a>
                <button class="home-button home-button--dark" type="submit">{{ __('messages.edit_item.submit') }} <span aria-hidden="true">&#8594;</span></button>
            </div>
        </form>
    </section>
@endsection
