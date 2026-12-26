<?php

namespace App\Http\Requests\Admin;

use App\Support\PasswordRules;
use App\Support\SafeText;
use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'fname' => trim((string) $this->input('fname', '')),
            'lname' => trim((string) $this->input('lname', '')),
            'phone' => preg_replace('/\D+/', '', (string) $this->input('phone', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'fname' => ['required', 'string', 'min:2', 'max:'.SafeText::PERSON_NAME_MAX, SafeText::personRule()],
            'lname' => ['required', 'string', 'min:2', 'max:'.SafeText::PERSON_NAME_MAX, SafeText::personRule()],
            'phone' => ['required', 'digits:10'],
            'password' => PasswordRules::optional(),
            'profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'fname.required' => 'First name is required.',
            'fname.min' => 'First name must be at least 2 characters.',
            'fname.max' => 'First name must not exceed '.SafeText::PERSON_NAME_MAX.' characters.',
            'fname.regex' => SafeText::personMessage('First name'),
            'lname.required' => 'Last name is required.',
            'lname.min' => 'Last name must be at least 2 characters.',
            'lname.max' => 'Last name must not exceed '.SafeText::PERSON_NAME_MAX.' characters.',
            'lname.regex' => SafeText::personMessage('Last name'),
            'phone.required' => 'Phone number is required.',
            'phone.digits' => 'Phone number must be exactly 10 digits.',
            ...PasswordRules::messages(),
            'profile.image' => 'Upload a valid image file.',
            'profile.mimes' => 'Upload a JPG, PNG, or WEBP image.',
            'profile.max' => 'Image must be 2MB or smaller.',
        ];
    }
}
