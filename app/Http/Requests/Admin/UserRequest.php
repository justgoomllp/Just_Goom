<?php

namespace App\Http\Requests\Admin;

use App\Support\EmailAddress;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use App\Models\User;
use App\Support\PasswordRules;
use App\Support\SafeText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'status' => $this->input('status'),
            'category_id' => $this->category_id ?: null,
            'sub_category_id' => array_values(array_unique(array_filter(
                array_map(static fn ($id) => trim((string) $id), (array) $this->input('sub_category_id', [])),
                static fn ($id) => $id !== ''
            ))),
            'email_verified' => $this->boolean('email_verified'),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'fname' => trim((string) $this->input('fname', '')),
            'lname' => trim((string) $this->input('lname', '')),
            'phone' => preg_replace('/\D+/', '', (string) $this->input('phone', '')),
            'country' => trim((string) $this->input('country', '')),
            'state' => trim((string) $this->input('state', '')),
            'city' => trim((string) $this->input('city', '')),
        ]);

        if (! $this->isMethod('put') && ! $this->isMethod('patch')) {
            $this->merge([
                'referral_code' => $this->filled('referral_code')
                    ? strtoupper(trim((string) $this->input('referral_code')))
                    : null,
            ]);
        }
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');

        $rules = [
            'type' => ['required', Rule::in(['user', 'agent', 'admin'])],
            'email' => [
                'required',
                // An unchanged old address must not block other edits.
                ...($isUpdate && $this->input('email') === strtolower((string) $this->route('user')?->email)
                    ? ['email', 'max:254']
                    : EmailAddress::rules()),
                Rule::unique('users', 'email')->ignore($this->route('user')),
            ],
            'fname' => ['required', 'string', 'min:2', 'max:'.SafeText::PERSON_NAME_MAX, SafeText::personRule()],
            'lname' => ['required', 'string', 'min:2', 'max:'.SafeText::PERSON_NAME_MAX, SafeText::personRule()],
            'password' => $isUpdate ? PasswordRules::optional() : PasswordRules::requiredUnconfirmed(),
            'phone' => ['required', 'digits:10'],
            'country' => ['required', 'string', 'max:100', Rule::exists('countries', 'name')],
            'state' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'sub_category_id' => ['nullable', 'array'],
            'sub_category_id.*' => [
                'integer',
                Rule::exists('sub_categories', 'id')->where(function ($query) {
                    if ($this->input('category_id')) {
                        $query->where('category_id', $this->input('category_id'));
                    }
                }),
            ],
            'profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            // Admins cannot change their own status, so they cannot lock themselves out.
            'status' => ['nullable', Rule::in($this->isOwnAccount() ? [$this->user()->status] : [0, 1, 2])],
            'email_verified' => ['nullable', 'boolean'],
        ];

        if (! $isUpdate) {
            $rules['referral_code'] = [
                'nullable',
                'string',
                'size:8',
                'regex:/^[A-Z0-9]{8}$/',
                Rule::unique('users', 'referral_code'),
            ];
        }

        return $rules;
    }

    private function isOwnAccount(): bool
    {
        $target = $this->route('user');

        return $target instanceof User && $target->is($this->user());
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Please select a role.',
            'status.in' => $this->isOwnAccount()
                ? 'You cannot change your own status.'
                : 'Please select a valid status.',
            'fname.required' => 'First name is required.',
            'fname.min' => 'First name must be at least 2 characters.',
            'fname.max' => 'First name must not exceed '.SafeText::PERSON_NAME_MAX.' characters.',
            'fname.regex' => SafeText::personMessage('First name'),
            'lname.required' => 'Last name is required.',
            'lname.min' => 'Last name must be at least 2 characters.',
            'lname.max' => 'Last name must not exceed '.SafeText::PERSON_NAME_MAX.' characters.',
            'lname.regex' => SafeText::personMessage('Last name'),
            'email.required' => 'Email is required.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'This email is already registered.',
            'referral_code.unique' => 'This referral code is already in use.',
            'referral_code.size' => 'Referral code must be exactly 8 characters.',
            'referral_code.regex' => 'Referral code must be exactly 8 letters or numbers.',
            ...PasswordRules::messages(),
            'phone.required' => 'Phone number is required.',
            'phone.digits' => 'Phone number must be exactly 10 digits.',
            'country.required' => 'Please select a country.',
            'country.exists' => 'Selected country is invalid.',
            'state.required' => 'Please select a state.',
            'city.required' => 'Please select a city.',
            'category_id.exists' => 'Selected category is invalid.',
            'sub_category_id.*.exists' => 'Selected sub category does not belong to the chosen category.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $countryName = $this->input('country');
            $stateName = $this->input('state');
            $cityName = $this->input('city');

            if (! $countryName || ! $stateName) {
                return;
            }

            $country = Country::query()->where('name', $countryName)->first();
            if (! $country) {
                return;
            }

            $state = State::query()
                ->where('country_id', $country->id)
                ->where('name', $stateName)
                ->first();

            if (! $state) {
                $validator->errors()->add('state', 'Selected state does not belong to the chosen country.');

                return;
            }

            if (! $cityName) {
                return;
            }

            $city = City::query()
                ->where('state_id', $state->id)
                ->where('name', $cityName)
                ->first();

            if (! $city) {
                $validator->errors()->add('city', 'Selected city does not belong to the chosen state.');
            }
        });

        $validator->after(function (Validator $validator) {
            $code = strtoupper(trim((string) $this->input('referral_code', '')));
            if ($code === '') {
                return;
            }

            $exists = User::withTrashed()
                ->whereRaw('UPPER(referral_code) = ?', [$code])
                ->exists();

            if ($exists && ! $validator->errors()->has('referral_code')) {
                $validator->errors()->add('referral_code', 'This referral code is already in use.');
            }
        });
    }
}
