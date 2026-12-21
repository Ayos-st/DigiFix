<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Ticket::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', Rule::exists('ticket_categories', 'id')->where('is_active', true)],
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'impact' => ['required', 'string', Rule::in(['Rendah', 'Sedang', 'Tinggi'])],
            'safety_risk' => ['required', 'boolean'],
            'asset_name' => ['nullable', 'string', 'max:255'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul laporan wajib diisi.',
            'description.required' => 'Deskripsi masalah wajib diisi.',
            'category_id.required' => 'Kategori kerusakan wajib dipilih.',
            'category_id.exists' => 'Kategori kerusakan yang dipilih tidak valid atau nonaktif.',
            'location_id.required' => 'Lokasi kejadian wajib dipilih.',
            'location_id.exists' => 'Lokasi yang dipilih tidak valid atau nonaktif.',
            'impact.required' => 'Tingkat dampak wajib dipilih.',
            'impact.in' => 'Tingkat dampak harus Rendah, Sedang, atau Tinggi.',
            'safety_risk.required' => 'Risiko keselamatan wajib dipilih.',
            'attachments.max' => 'Maksimal 5 foto bukti yang dapat diunggah sekaligus.',
            'attachments.*.file' => 'Lampiran harus berupa berkas gambar yang valid.',
            'attachments.*.mimes' => 'Foto bukti harus berformat JPG, JPEG, atau PNG.',
            'attachments.*.max' => 'Ukuran setiap foto bukti maksimal 2 MB.',
        ];
    }
}
