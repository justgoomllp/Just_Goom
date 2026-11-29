<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @author KP PATEL
 */
class AssignAgentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'agent_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('type', 'agent')
                        ->where('status', User::STATUS_ACTIVE)
                        ->whereNull('deleted_at');
                }),
            ],
            'customer_ids' => ['sometimes', 'array', 'min:1'],
            'customer_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('type', 'user')->whereNull('deleted_at');
                }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'agent_id.required' => 'Please select an agent.',
            'agent_id.exists' => 'Selected agent is invalid or inactive.',
            'customer_ids.required' => 'Please select at least one customer.',
            'customer_ids.min' => 'Please select at least one customer.',
        ];
    }
}
