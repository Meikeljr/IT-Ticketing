<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAdminTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Ticket::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', UserRole::User->value)
                    ->where('is_active', true),
            ],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'description' => ['required', 'string', 'max:5000'],
            'asset_information' => ['nullable', 'string', 'max:2000'],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'file',
                'max:5120',
                'mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,txt,zip',
            ],
        ];
    }

    /**
     * Ensure the selected reporter has a department to assign to the ticket.
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('user_id') || ! $this->filled('user_id')) {
                    return;
                }

                $hasDepartment = User::query()
                    ->whereKey($this->integer('user_id'))
                    ->whereNotNull('department_id')
                    ->exists();

                if (! $hasDepartment) {
                    $validator->errors()->add(
                        'user_id',
                        __('User yang dipilih belum memiliki departemen. Perbarui data user terlebih dahulu.'),
                    );
                }
            },
        ];
    }
}
