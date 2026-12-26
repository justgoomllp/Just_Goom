<?php

namespace App\Http\Requests\Front;

use App\Support\ContactSubjects;
use App\Support\EmailAddress;
use App\Support\SafeText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/\D+/', '', $this->text('phone'));
        // The form already shows +91, so accept numbers typed with 91 or 0 in front.
        $phone = preg_replace('/^(?:91|0)(?=\d{10}$)/', '', $phone);

        $this->merge([
            'name' => trim($this->text('name')),
            'email' => strtolower(trim($this->text('email'))),
            'phone' => $phone ?: null,
            'subject' => trim($this->text('subject')),
            // Browsers send line breaks as two characters; count them as one, like the page does.
            'message' => trim(str_replace("\r\n", "\n", $this->text('message'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100', SafeText::personRule()],
            'email' => ['required', ...EmailAddress::rules()],
            'phone' => ['nullable', 'digits:10'],
            'subject' => ['required', Rule::in(ContactSubjects::ALL)],
            'message' => ['required', 'string', 'min:10', 'max:1200'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Full name is required.',
            'name.min' => 'Full name must be at least 2 characters.',
            'name.max' => 'Full name must not exceed 100 characters.',
            'name.regex' => SafeText::personMessage('Full name'),
            'email.required' => 'Email address is required.',
            'email.email' => 'Enter a valid email address.',
            'email.max' => 'Email address must not exceed 254 characters.',
            'phone.digits' => 'Mobile number must be exactly 10 digits.',
            'subject.required' => 'Please select a subject.',
            'subject.in' => 'Please select a subject from the list.',
            'message.required' => 'Message is required.',
            'message.min' => 'Message must be at least 10 characters.',
            'message.max' => 'Message must not exceed 1200 characters.',
        ];
    }

    private function text(string $key): string
    {
        $value = $this->input($key);

        return is_scalar($value) ? (string) $value : '';
    }
}
