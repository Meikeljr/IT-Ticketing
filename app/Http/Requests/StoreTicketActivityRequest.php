<?php

namespace App\Http\Requests;

use App\Enums\ActivityVisibility;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketActivityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('addActivity', $this->route('ticket')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'it_personnel_id' => [
                'required',
                'integer',
                Rule::exists('it_personnel', 'id')->where('is_active', true),
            ],
            'activity_type' => ['required', 'string', Rule::in(['troubleshooting', 'note', 'update'])],
            'visibility' => ['required', Rule::enum(ActivityVisibility::class)],
            'description' => ['required', 'string', 'max:5000'],
        ];
    }
}
