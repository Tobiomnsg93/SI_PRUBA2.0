<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() && $this->user()?->aktif;
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', 'in:ruangan,barang'],
            'room_id' => ['required_if:jenis,ruangan', 'nullable', 'integer', 'exists:rooms,id'],
            'item_id' => ['required_if:jenis,barang', 'nullable', 'integer', 'exists:items,id'],
            'jumlah' => ['required_if:jenis,barang', 'nullable', 'integer', 'min:1'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'keperluan' => ['required', 'string', 'min:5', 'max:3000'],
            'nomor_surat_pengajuan' => ['nullable', 'string', 'max:100'],
            'surat_pengajuan' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'surat_pengajuan.required' => 'Surat pengajuan wajib diunggah.',
            'surat_pengajuan.mimes' => 'Surat pengajuan harus berupa PDF, JPG, atau PNG.',
            'surat_pengajuan.max' => 'Ukuran surat pengajuan maksimal 2 MB.',
            'jam_selesai.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'tanggal.after_or_equal' => 'Tanggal peminjaman tidak boleh sudah lewat.',
        ];
    }
}
