<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'notify_report_updates' => $this->boolean('notify_report_updates'),
            'notify_possible_matches' => $this->boolean('notify_possible_matches'),
            'notify_community_notes' => $this->boolean('notify_community_notes'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'area' => ['nullable', 'string', 'max:100'],
            'language' => ['required', Rule::in(['en', 'gu', 'hi'])],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'notify_report_updates' => ['boolean'],
            'notify_possible_matches' => ['boolean'],
            'notify_community_notes' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'avatar.image' => __('messages.flash.photo_must_be_jpg_png'),
            'avatar.mimes' => __('messages.flash.photo_must_be_jpg_png'),
            'avatar.max' => __('messages.flash.photo_too_large'),
            'avatar.uploaded' => __('messages.flash.photo_upload_failed'),
        ];
    }
}
