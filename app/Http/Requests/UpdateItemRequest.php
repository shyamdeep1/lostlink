<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'location' => ['required', 'string', 'max:255'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.image' => __('messages.flash.photo_must_be_jpg_png'),
            'image.mimes' => __('messages.flash.photo_must_be_jpg_png'),
            'image.max' => __('messages.flash.photo_too_large'),
            'image.uploaded' => __('messages.flash.photo_upload_failed'),
        ];
    }
}
