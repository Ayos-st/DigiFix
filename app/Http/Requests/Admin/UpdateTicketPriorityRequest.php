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

        $reason = $this->input('priority_override_reason');

        $this->merge([
            'final_priority' => $normalizedPriority?->value ?? $this->input('final_priority'),
            'priority_override_reason' => is_string($reason) ? trim($reason) : $reason,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $ticket = $this->route('ticket');
        $newPriority = Priority::tryFromInsensitive(
            is_string($this->input('final_priority')) ? $this->input('final_priority') : null
        );

        $requiresOverrideReason = $ticket instanceof Ticket
            && $ticket->ai_priority !== null
            && $newPriority !== null
            && $newPriority !== $ticket->ai_priority;

        return [
            'final_priority' => ['required', Rule::enum(Priority::class)],
            'priority_override_reason' => [
                $requiresOverrideReason ? 'required' : 'nullable',
                'string',
                'max:1000',
            ],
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
            'priority_override_reason.required' => 'Alasan override wajib diisi jika prioritas final berbeda dari rekomendasi AI.',
        ];
    }
}
