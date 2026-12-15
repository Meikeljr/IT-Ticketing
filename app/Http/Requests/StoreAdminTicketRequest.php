<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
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
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'description' => ['required', 'string', 'max:5000'],
            'asset_information' => ['nullable', 'string', 'max:2000'],
            'location_text' => ['nullable', 'string', 'max:100'],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'reported_at' => ['nullable', 'date'],
            'started_at' => ['nullable', 'date'],
            'resolved_at' => ['nullable', 'date'],
            'resolved_by' => [
                'nullable',
                'required_with:resolved_at',
                'integer',
                Rule::exists('it_personnel', 'id')->where('is_active', true),
            ],
            'resolution_notes' => ['nullable', 'required_with:resolved_at', 'string', 'max:5000'],
            'final_status' => [
                'nullable',
                Rule::in([TicketStatus::Resolved->value, TicketStatus::Closed->value]),
            ],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'file',
                'max:5120',
                'mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,txt,zip',
            ],
        ];
    }

    /**
     * Validate chronological order: reported_at <= started_at <= resolved_at <= now.
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['reported_at', 'started_at', 'resolved_at'])) {
                    return;
                }

                $now = now();
                $reportedAt = $this->parseDateTime('reported_at');
                $startedAt = $this->parseDateTime('started_at');
                $resolvedAt = $this->parseDateTime('resolved_at');

                if ($reportedAt !== null && $reportedAt->greaterThan($now)) {
                    $validator->errors()->add('reported_at', __('Tanggal lapor tidak boleh melebihi waktu sekarang.'));
                }

                if ($startedAt !== null && $startedAt->greaterThan($now)) {
                    $validator->errors()->add('started_at', __('Waktu mulai tidak boleh melebihi waktu sekarang.'));
                }

                if ($resolvedAt !== null && $resolvedAt->greaterThan($now)) {
                    $validator->errors()->add('resolved_at', __('Waktu selesai tidak boleh melebihi waktu sekarang.'));
                }

                if ($reportedAt !== null && $startedAt !== null && $reportedAt->greaterThan($startedAt)) {
                    $validator->errors()->add('started_at', __('Waktu mulai harus setelah atau sama dengan tanggal lapor.'));
                }

                if ($startedAt !== null && $resolvedAt !== null && $startedAt->greaterThan($resolvedAt)) {
                    $validator->errors()->add('resolved_at', __('Waktu selesai harus setelah atau sama dengan waktu mulai.'));
                }

                if ($reportedAt !== null && $resolvedAt !== null && $reportedAt->greaterThan($resolvedAt)) {
                    $validator->errors()->add('resolved_at', __('Waktu selesai harus setelah atau sama dengan tanggal lapor.'));
                }
            },
        ];
    }

    private function parseDateTime(string $key): ?Carbon
    {
        if (! $this->filled($key)) {
            return null;
        }

        return Carbon::parse($this->string($key)->value(), config('app.timezone'));
    }
}
