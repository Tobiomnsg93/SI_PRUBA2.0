<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Serif, serif; font-size: 12px; line-height: 1.55; }
        .kop { text-align: center; border-bottom: 2px solid #000; padding-bottom: 8px; }
        .kop strong { display: block; font-size: 15px; }
        h1 { text-align: center; margin: 18px 0 4px; font-size: 15px; text-decoration: underline; }
        .nomor { text-align: center; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        th, td { border: 1px solid #333; padding: 6px; text-align: left; vertical-align: top; }
        .ttd { width: 45%; margin-left: auto; margin-top: 32px; text-align: center; }
        .kode { margin-top: 28px; font-size: 10px; border-top: 1px solid #777; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="kop">
        <strong>UNIVERSITAS UDAYANA</strong>
        Fakultas Teknik - Program Studi Teknik Elektro<br>
        Jalan Kampus Bukit Jimbaran, Bali
    </div>
    <h1>SURAT DISPOSISI PEMINJAMAN</h1>
    <div class="nomor">Nomor: {{ $booking->disposition->nomor_surat }}</div>
    <p>Dengan ini memberikan disposisi peminjaman kepada:</p>
    <table>
        <tr><th width="28%">Nama</th><td>{{ $booking->nama_peminjam }}</td></tr>
        <tr><th>NIM</th><td>{{ $booking->nim_peminjam }}</td></tr>
        <tr><th>Jenis</th><td>{{ ucfirst($booking->jenis) }}</td></tr>
        <tr><th>{{ $booking->jenis === 'ruangan' ? 'Ruangan' : 'Barang' }}</th><td>{{ $booking->jenis === 'ruangan' ? $booking->room?->nama : $booking->item?->nama }}{{ $booking->jenis === 'barang' ? ' (' . $booking->jumlah . ' unit)' : '' }}</td></tr>
        <tr><th>Tanggal</th><td>{{ $booking->tanggal->format('d M Y') }}</td></tr>
        <tr><th>Waktu WITA</th><td>{{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }} WITA</td></tr>
        <tr><th>Keperluan</th><td>{{ $booking->keperluan }}</td></tr>
        @if($booking->disposition->catatan)
        <tr><th>Catatan</th><td>{{ $booking->disposition->catatan }}</td></tr>
        @endif
    </table>
    <p>Surat ini harus ditunjukkan kepada pengelola pada saat peminjaman.</p>
    <div class="ttd">
        Denpasar, {{ $booking->disposition->tanggal_surat->format('d M Y') }}<br>
        {{ $booking->disposition->signer?->jabatan }}<br><br><br>
        <strong>{{ $booking->disposition->signer?->nama }}</strong><br>
        NIP. {{ $booking->disposition->signer?->nip ?? '-' }}
    </div>
    <div class="kode">Kode verifikasi: {{ $booking->disposition->kode_verifikasi }} | Verifikasi: /verifikasi/{{ $booking->disposition->kode_verifikasi }}</div>
</body>
</html>
