<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UploadBrandingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // L'utilisateur doit être admin
        return Auth::check() && Auth::user()->is_admin;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'logo' => [
                'nullable',
                'image',
                'mimes:png,jpg,jpeg,gif,webp',
                'max:5120', // 5MB
                'dimensions:min_width=100,min_height=100,max_width=2048,max_height=2048',
            ],
            'icon' => [
                'nullable',
                'image',
                'mimes:png,jpg,jpeg,gif,webp',
                'max:5120', // 5MB
                'dimensions:min_width=64,min_height=64,max_width=512,max_height=512',
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'logo.image' => 'Le logo doit être une image valide.',
            'logo.mimes' => 'Le logo doit être au format PNG, JPG, JPEG, GIF ou WEBP.',
            'logo.max' => 'Le logo ne doit pas dépasser 5MB.',
            'logo.dimensions' => 'Le logo doit faire entre 100x100 et 2048x2048 pixels.',

            'icon.image' => 'L\'icône doit être une image valide.',
            'icon.mimes' => 'L\'icône doit être au format PNG, JPG, JPEG, GIF ou WEBP.',
            'icon.max' => 'L\'icône ne doit pas dépasser 5MB.',
            'icon.dimensions' => 'L\'icône doit faire entre 64x64 et 512x512 pixels.',
        ];
    }
}
