@extends('layouts.app')

@section('content')
    <section class="report-hero report-hero--found">
        <div>
            <p class="home-kicker">{{ __('messages.create_item.found_hero_kicker') }}</p>
            <h1>{!! __('messages.create_item.found_hero_title') !!}</h1>
            <p class="report-hero__copy">{{ __('messages.create_item.found_hero_copy') }}</p>
        </div>
        <div class="report-hero__step" aria-label="{{ __('messages.create_item.report_progress_aria') }}">
            <strong>01</strong>
            <span>{{ __('messages.create_item.of_steps') }}</span>
            <i></i>
            <small>{!! __('messages.create_item.found_step_tip') !!}</small>
        </div>
    </section>

    <section class="report-form-section report-form-section--found" aria-labelledby="found-form-title">
        <div class="report-form-intro">
            <p class="home-kicker">{{ __('messages.create_item.found_form_kicker') }}</p>
            <h2 id="found-form-title">{{ __('messages.create_item.found_form_title') }}</h2>
            <p>{{ __('messages.create_item.preview_note') }}</p>
            <div class="report-form-intro__tip">
                <span aria-hidden="true">&#10003;</span>
                <p><strong>{{ __('messages.create_item.helpful_detail') }}</strong><br>{{ __('messages.create_item.found_tip_body') }}</p>
            </div>
        </div>

        <form class="report-form" action="{{ route('items.store.found') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="report-form__progress" aria-label="{{ __('messages.create_item.form_progress_aria') }}">
                <span class="report-form__progress--active">{{ __('messages.create_item.step_1_label') }}</span>
                <span>{{ __('messages.create_item.step_2_label') }}</span>
                <span>{{ __('messages.create_item.step_3_label') }}</span>
            </div>

            <div class="report-form__field-group">
                <label for="found-item-name">{{ __('messages.items.what_found') }}</label>
                <input id="found-item-name" name="title" type="text" value="{{ old('title') }}" placeholder="{{ __('messages.create_item.found_title_placeholder') }}">
                @error('title') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
            </div>

            <div class="report-form__two-col">
                <div class="report-form__field-group">
                    <label for="found-item-category">{{ __('messages.items.category') }}</label>
                    <select id="found-item-category" name="category_id">
                        <option value="" selected disabled>{{ __('messages.items.choose_category') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id') === $category->id)>{{ $category->display_name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
                </div>
                <div class="report-form__field-group">
                    <label for="found-item-date">{{ __('messages.items.found_date') }}</label>
                    <input id="found-item-date" name="date_occurred" type="date" value="{{ old('date_occurred') }}">
                    @error('date_occurred') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="report-form__field-group">
                <label for="found-item-place">{{ __('messages.items.location_found') }}</label>
                <input id="found-item-place" name="location" type="text" value="{{ old('location') }}" placeholder="{{ __('messages.create_item.found_location_placeholder') }}">
                @error('location') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
            </div>

            <div class="report-form__field-group">
                <label for="found-item-description">{{ __('messages.items.description_found') }}</label>
                <textarea id="found-item-description" name="description" rows="4" placeholder="{{ __('messages.create_item.found_desc_placeholder') }}">{{ old('description') }}</textarea>
                @error('description') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
            </div>

            <div class="report-form__upload">
                <label for="found-item-image">
                    <span class="report-form__upload-icon" aria-hidden="true">&#43;</span>
                    <span><strong>{{ __('messages.items.add_photo') }}</strong><small>{{ __('messages.create_item.upload_subtitle') }}</small></span>
                </label>
                <input id="found-item-image" name="image" type="file" accept="image/png,image/jpeg">
                @error('image') <p style="color:#b42318;font-size:.875rem;margin:.25rem 0 0">{{ $message }}</p> @enderror
            </div>

            <div class="report-form__actions">
                <a class="home-text-link" href="{{ route('items.index') }}">{{ __('messages.actions.back_reports') }} <span aria-hidden="true">&#8592;</span></a>
                <button class="home-button home-button--dark" type="submit">{{ __('messages.actions.continue') }} <span aria-hidden="true">&#8594;</span></button>
            </div>
        </form>
    </section>
@endsection
