<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Surat SIPRUBA</title>
    <style>
        body { margin: 0; background: #eef2f7; font-family: Arial, sans-serif; color: #1e293b; }
        main { max-width: 640px; margin: 48px auto; background: #fff; border: 1px solid #dbe1ea; border-radius: 10px; padding: 28px; }
        .valid { color: #047857; font-weight: bold; }
        dl { display: grid; grid-template-columns: 180px 1fr; gap: 10px; font-size: 14px; }
        dt { color: #64748b; } dd { margin: 0; font-weight: bold; }
    </style>
</head>
<body>
<main>
    <div class="valid">SURAT TERDAFTAR DALAM SISTEM SIPRUBA</div>
    <h1>Verifikasi Surat Disposisi</h1>
    <dl>
        <dt>Nomor surat</dt><dd>{{ $disposition->nomor_surat }}</dd>
        <dt>Peminjam</dt><dd>{{ $disposition->booking->nama_peminjam }} ({{ $disposition->booking->nim_peminjam }})</dd>
        <dt>Objek</dt><dd>{{ $disposition->booking->jenis === 'ruangan' ? $disposition->booking->room?->nama : $disposition->booking->item?->nama }}</dd>
        <dt>Tanggal peminjaman</dt><dd>{{ $disposition->booking->tanggal->format('d M Y') }}</dd>
        <dt>Penandatangan</dt><dd>{{ $disposition->signer?->nama }}</dd>
    </dl>
</main>
</body>
</html>
