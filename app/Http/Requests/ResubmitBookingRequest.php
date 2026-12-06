<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResubmitBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() && $this->user()?->aktif;
    }

    public function rules(): array
    {
        return [
            'surat_pengajuan' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'surat_pengajuan.required' => 'Surat pengajuan baru wajib diunggah.',
            'surat_pengajuan.max' => 'Ukuran surat pengajuan maksimal 2 MB.',
        ];
    }
}
