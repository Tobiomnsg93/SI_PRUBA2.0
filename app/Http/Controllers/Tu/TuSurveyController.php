<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\BookingSurvey;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TuSurveyController extends Controller
{
    public function surveys()
    {
        $surveys = BookingSurvey::with(['booking.room', 'booking.item', 'item', 'user'])
            ->latest()->get()->map(fn (BookingSurvey $survey) => [
                'id' => $survey->id,
                'booking_id' => $survey->booking_id,
                'nama' => $survey->user?->name,
                'barang' => $survey->item?->nama,
                'kondisi' => str($survey->kondisi_setelah)->replace('_', ' ')->ucfirst()->value(),
                'jumlah' => $survey->jumlah_bermasalah,
                'catatan' => $survey->catatan,
                'ditindaklanjuti' => $survey->ditindaklanjuti,
                'tanggal' => $survey->created_at?->format('d M Y'),
            ]);

        return Inertia::render('TU/Index', [
            'section' => 'surveys',
            'title' => 'Hasil Survei',
            'surveys' => $surveys,
        ]);
    }

    public function followUp(Request $request, BookingSurvey $survey)
    {
        $validated = $request->validate(['catatan_tu' => 'nullable|string|max:3000']);

        DB::transaction(function () use ($survey, $validated) {
            $survey = BookingSurvey::whereKey($survey->id)->lockForUpdate()->firstOrFail();
            if ($survey->ditindaklanjuti) {
                return;
            }
            if (in_array($survey->kondisi_setelah, ['rusak_ringan', 'rusak_berat', 'hilang'])) {
                $item = Item::whereKey($survey->item_id)->lockForUpdate()->firstOrFail();
                $newBroken = min($item->stok_total, $item->stok_rusak + $survey->jumlah_bermasalah);
                $item->stok_rusak = $newBroken;
                if ($newBroken >= $item->stok_total) {
                    $item->kondisi = 'rusak';
                }
                $item->catatan_kondisi = $validated['catatan_tu'] ?: $item->catatan_kondisi;
                $item->save();
            }
            $survey->ditindaklanjuti = true;
            $survey->catatan_tu = $validated['catatan_tu'] ?? null;
            $survey->save();
        });

        return back()->with('success', 'Survei telah ditindaklanjuti.');
    }
}
