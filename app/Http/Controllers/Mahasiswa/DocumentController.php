<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSurvey;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function dispositionPdf(Booking $booking)
    {
        abort_unless(request()->user()->isTu() || $booking->user_id === request()->user()->id, 403);
        $booking->load(['room', 'item', 'disposition.signer', 'disposition.penerbit']);
        abort_unless($booking->disposition, 404);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('disposition', ['booking' => $booking])
            ->setPaper('a4', 'portrait');
        $filename = 'surat-disposisi-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $booking->disposition->nomor_surat) . '.pdf';

        return $pdf->download($filename);
    }

    public function privateApplication(Booking $booking)
    {
        abort_unless(request()->user()->isTu() || $booking->user_id === request()->user()->id, 403);
        abort_if(!$booking->surat_pengajuan || !Storage::disk('local')->exists($booking->surat_pengajuan), 404);

        return Storage::disk('local')->download($booking->surat_pengajuan);
    }

    public function privateSurvey(BookingSurvey $survey)
    {
        abort_unless(request()->user()->isTu() || $survey->user_id === request()->user()->id, 403);
        abort_if(!$survey->foto || !Storage::disk('local')->exists($survey->foto), 404);

        return Storage::disk('local')->download($survey->foto);
    }
}
