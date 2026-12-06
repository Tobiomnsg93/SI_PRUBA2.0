<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSurveyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() && $this->user()?->aktif;
    }

    public function rules(): array
    {
        return [
            'kondisi_setelah' => ['required', Rule::in(['baik', 'rusak_ringan', 'rusak_berat', 'hilang'])],
            'jumlah_bermasalah' => ['required', 'integer', 'min:0'],
            'fungsi_normal' => ['required', 'boolean'],
            'kelengkapan_lengkap' => ['required', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:3000'],
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $kondisi = $this->input('kondisi_setelah');
            $jumlah = (int) $this->input('jumlah_bermasalah', 0);
            $booking = $this->route('booking');

            if ($kondisi === 'baik' && $jumlah !== 0) {
                $validator->errors()->add('jumlah_bermasalah', 'Jumlah bermasalah harus 0 untuk kondisi Baik.');
            }
            if ($kondisi !== 'baik' && $jumlah < 1) {
                $validator->errors()->add('jumlah_bermasalah', 'Jumlah bermasalah minimal 1 untuk kondisi selain Baik.');
            }
            if ($kondisi !== 'baik' && !$this->hasFile('foto')) {
                $validator->errors()->add('foto', 'Foto bukti wajib untuk kondisi rusak atau hilang.');
            }
            if ($booking && $kondisi !== 'baik' && $jumlah > (int) $booking->jumlah) {
                $validator->errors()->add('jumlah_bermasalah', 'Jumlah bermasalah tidak boleh melebihi jumlah unit yang dipinjam.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto.mimes' => 'Foto bukti harus berupa JPG atau PNG.',
        ];
    }
}
