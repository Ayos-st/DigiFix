<?php

namespace App\Http\Requests\Admin;

use App\Enums\Priority;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketPriorityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');

        return $ticket instanceof Ticket && ($this->user()?->can('setPriority', $ticket) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $normalizedPriority = Priority::tryFromInsensitive(
            is_string($this->input('final_priority')) ? $this->input('final_priority') : null
        );

        $this->merge([
            'final_priority' => $normalizedPriority?->value ?? $this->input('final_priority'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'final_priority' => ['required', Rule::enum(Priority::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'final_priority.required' => 'Prioritas final wajib dipilih.',
            'final_priority.Illuminate\Validation\Rules\Enum' => 'Prioritas final harus Kritis, Tinggi, Sedang, atau Rendah.',
        ];
    }
}
