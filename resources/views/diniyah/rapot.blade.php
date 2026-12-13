@php
    /**
     * RAPOR DINIYAH BERBAHASA ARAB (1 Okt 2026)
     * =====================================================================
     * Keputusan Kepala Sekolah: bahasa Arab DENGAN TERJEMAHAN KECIL bahasa
     * Indonesia di bawah tiap label; nama Latin punya kolom transliterasi Arab;
     * rekap kehadiran diambil otomatis dari absensi pertemuan.
     *
     * Semua label diambil dari App\Support\DiniyahArab supaya layar & cetakan
     * memakai istilah yang sama. JANGAN menulis label Arab langsung di sini.
     */
    use App\Support\DiniyahArab;

    $L = fn (string $kunci, string $bagian = 'arab') => DiniyahArab::label($kunci, $bagian);
    $s = $siswa;
    $daftarNilai = $nilai['baris'];
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>كشف الدرجات — Rapor Diniyah {{ $s->nama_lengkap }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e2e8f0; font-family: Inter, system-ui, sans-serif; color: #0f172a; direction: rtl; text-align: right; }
        /* Bilah tombol tetap LTR supaya urutan tombol wajar */
        .bar { max-width: 820px; margin: 16px auto 0; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; direction: ltr; }
        .bar a, .bar button { font: inherit; font-size: 12.5px; font-weight: 800; padding: 8px 14px; border-radius: 9px; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; cursor: pointer; text-decoration: none; }
        .bar button { background: #1e293b; color: #fff; border-color: #1e293b; }
        .hal { max-width: 820px; margin: 16px auto 32px; background: #fff; padding: 34px 38px; box-shadow: 0 1px 3px rgba(15,23,42,.15); }
        .arab { font-family: Amiri, serif; direction: rtl; }
        .judul { text-align: center; margin: 0 0 6px; padding-bottom: 9px; border-bottom: 2px solid #0f172a; font-family: Amiri, serif; font-size: 21px; font-weight: 700; }
        .judul-id { text-align: center; font-size: 10px; font-weight: 600; color: #94a3b8; }
        table { border-collapse: collapse; width: 100%; }
        .identitas { margin-top: 16px; }
        .identitas td { padding: 3px 6px; vertical-align: top; font-size: 12.5px; }
        .identitas .lb { font-family: Amiri, serif; font-size: 15px; font-weight: 700; white-space: nowrap; width: 150px; }
        .identitas .lb-id { display: block; font-family: Inter, sans-serif; font-size: 9px; font-weight: 600; color: #94a3b8; direction: ltr; }
        .identitas .isi { font-weight: 800; }
        .nama-arab { font-family: Amiri, serif; direction: rtl; font-size: 19px; font-weight: 700; }
        .blok { margin-top: 18px; }
        .blok > h2 { font-family: Amiri, serif; font-size: 17px; margin: 0 0 6px; padding-bottom: 4px; border-bottom: 1px solid #cbd5e1; }
        .blok > h2 { display: flex; align-items: baseline; flex-wrap: wrap; column-gap: 8px; }
        .blok > h2 .nomor { display: inline-block; flex: 0 0 auto; min-width: 22px; padding: 1px 0; border: 1px solid #94a3b8; border-radius: 5px; font-family: Amiri, serif; font-size: 13px; line-height: 1.25; font-weight: 700; color: #0f172a; text-align: center; }
        .blok > h2 span:not(.nomor) { flex: 1 1 100%; }
        .blok > h2 span { display: block; font-family: Inter, sans-serif; font-size: 9.5px; font-weight: 600; color: #94a3b8; direction: ltr; }
        table.tabel th, table.tabel td { border: 1px solid #94a3b8; padding: 5px 7px; font-size: 12.5px; text-align: right; }
        table.tabel th { background: #f1f5f9; font-family: Amiri, serif; font-size: 15px; }
        table.tabel th span { display: block; font-family: Inter, sans-serif; font-size: 8.5px; font-weight: 600; color: #94a3b8; direction: ltr; }
        .tengah { text-align: center; }
        .angka { font-weight: 800; }
        .predikat { font-family: Amiri, serif; font-size: 15px; }
        .predikat-id { display: block; font-family: Inter, sans-serif; font-size: 8.5px; font-weight: 600; color: #94a3b8; direction: ltr; }
        /* Kelas pengganti ukuran tulis-di-baris supaya cetak F4 bisa diskalakan
           tanpa mengubah tampilan layar. */
        .nama-mapel { font-family: Amiri, serif; font-size: 15px; font-weight: 700; }
        .mapel-id { display: block; font-family: Inter, sans-serif; font-size: 9.5px; font-weight: 600; color: #94a3b8; direction: ltr; }
        .kehadiran-lb { font-size: 15px; }
        .kehadiran-id { font-family: Inter, sans-serif; font-size: 8.5px; font-weight: 600; color: #94a3b8; }
        .binaan-judul { font-family: Amiri, serif; font-size: 15px; font-weight: 700; }
        .binaan-ket { display: block; font-size: 11.5px; font-weight: 600; color: #475569; margin-top: 2px; overflow-wrap: anywhere; }
        .ttd-nipa { font-size: 9.5px; font-weight: 600; color: #94a3b8; }
        .baris-jumlah td { background: #f8fafc; font-weight: 800; }
        .ttd { display: flex; gap: 18px; margin-top: 34px; text-align: center; }
        .ttd > div { flex: 1; }
        .ttd.tunggal { justify-content: flex-end; }
        .ttd.tunggal > div { flex: 0 1 260px; }
        .ttd .peran { font-family: Amiri, serif; font-size: 15px; }
        .ttd .peran-id { font-size: 9px; font-weight: 600; color: #94a3b8; }
        .ttd .ruang { height: 62px; }
        .ttd .nama { font-weight: 800; font-size: 12.5px; border-top: 1px solid #94a3b8; padding-top: 3px; }
        .ttd .nama.arab { font-family: Amiri, serif; font-size: 17px; font-weight: 700; direction: rtl; }
        /* Layar kecil (HP): rapor tetap terbaca tanpa geser ke samping.
           Cetak tetap A4 (lihat @media print di bawah). */
        @media (max-width: 640px) {
            body { overflow-x: hidden; }
            .bar { margin: 10px auto 0; padding: 0 12px; }
            .bar a, .bar button { font-size: 12px; padding: 8px 12px; }
            .hal { max-width: 100%; margin: 10px auto 20px; padding: 16px 14px; }
            .judul { font-size: 18px; }
            table.identitas, table.identitas tbody, table.identitas tr, table.identitas td { display: block; width: 100%; }
            table.identitas tr { margin-bottom: 6px; }
            .identitas .lb { width: auto; white-space: normal; font-size: 14px; }
            .identitas .isi { padding-left: 0; }
            .nama-arab { font-size: 17px; }
            .ttd { flex-direction: column; gap: 26px; margin-top: 24px; }
            table.tabel th, table.tabel td { font-size: 11px; padding: 4px 5px; }
            table.tabel th { font-size: 13px; }
            .hal table { table-layout: auto; }
        }

        @media print {
            body { background: #fff; }
            .bar { display: none !important; }
            .hal { box-shadow: none; margin: 0; max-width: 100%; padding: 0; }
            /* KERTAS F4 / FOLIO (215 x 330 mm) — 13 Des 2026.
               Area cetak F4 (191 x 306 mm) ±12% lebih tinggi dari A4, jadi ukuran
               teks, padding baris, dan jarak antar-blok dinaikkan ±12% supaya
               halaman terisi proporsional (bukan menggantung di atas) dan tetap
               1 santri = 1 halaman. */
            .judul { font-size: 19px; padding-bottom: 6px; }
            .judul-id { font-size: 9.5px; }
            .identitas { margin-top: 8px; }
            .identitas td { padding: 2px 6px; font-size: 12.5px; }
            .identitas .lb { font-size: 14.5px; }
            .identitas .lb-id { font-size: 9px; }
            .nama-arab { font-size: 18px; }
            .blok { margin-top: 14px; }
            .blok > h2 { font-size: 19px; margin-bottom: 7px; }
            .blok > h2 .nomor { min-width: 24px; font-size: 14px; }
            .blok > h2 span { font-size: 9.5px; }
            table.tabel td { padding: 5px 8px !important; font-size: 12.5px !important; }
            table.tabel th { padding: 5px 8px !important; font-size: 14px !important; }
            table.tabel th span { font-size: 9px !important; }
            table.tabel td .arab { font-size: 13.5px !important; line-height: 1.25; }
            .nama-mapel { font-size: 17px; }
            .mapel-id { font-size: 10.5px; }
            .kehadiran-lb { font-size: 17px; }
            .kehadiran-id { font-size: 9.5px; }
            .binaan-judul { font-size: 17px; }
            .binaan-ket { font-size: 13px; }
            .predikat { font-size: 17px; }
            .predikat-id { font-size: 9.5px; }
            .baris-jumlah td { font-size: 13.5px !important; }
            .ttd { margin-top: 26px; }
            .ttd .peran { font-size: 15px; }
            .ttd .peran-id { font-size: 9px; }
            .ttd .ruang { height: 44px; }
            .ttd .nama { font-size: 12.5px; }
            .ttd .nama.arab { font-size: 18px; }
            .ttd-nipa { font-size: 10.5px; }
            @page { size: 215mm 330mm; margin: 12mm; }
        }
    </style>
</head>
<body>

<div class="bar">
    @if(empty($modeOrtu))
        <button type="button" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
    @endif
    <a href="{{ $kembaliKe ?? route('diniyah.rapor', ['periode' => $periode?->id]) }}">&larr; Kembali</a>
    @if(! empty($bolehPembinaan))
        <a href="{{ route('diniyah.pembinaan.siswa', ['siswa' => $s->id, 'periode' => $periode?->id]) }}">✎ Pembinaan khusus</a>
    @endif
    @if(! empty($modeOrtu))
        <span style="font-size: 12px; font-weight: 700; color: #64748b;">Untuk dilihat saja — wali murid tidak dapat mencetak rapor ini.</span>
    @endif
</div>
@if(! empty($modeOrtu))
    <style>@media print { body { display: none !important; } }</style>
@endif

<div class="hal">

    {{-- Tanpa kop sekolah (sama seperti rapor lain): langsung judul + garis. --}}
    <div class="judul">{{ $L('rapot') }}</div>
    <div class="judul-id">Rapor hasil belajar kajian diniyah{{ $periode ? ' · ' . DiniyahArab::angka($periode->label()) : '' }}</div>

    {{-- IDENTITAS --}}
    <table class="identitas">
        <tr>
            <td class="lb">{{ $L('nama') }}<span class="lb-id">Nama santri</span></td>
            <td class="isi">{{ $s->nama_lengkap }}</td>
            <td class="lb">{{ $L('kelas') }}<span class="lb-id">Kelas</span></td>
            <td class="isi">{{ $s->kelas }} <span class="arab">({{ DiniyahArab::kelasArab($s->kelas) }})</span></td>
        </tr>
        <tr>
            <td class="lb">{{ $L('nama_arab') }}<span class="lb-id">Nama dalam tulisan Arab</span></td>
            <td class="isi"><span class="nama-arab">{{ $s->nama_arab ?: '.................................' }}</span></td>
            <td class="lb">{{ $L('nisn') }}<span class="lb-id">NISN</span></td>
            <td class="isi">{{ $s->nisn ? DiniyahArab::angka($s->nisn) : '—' }}</td>
        </tr>
        <tr>
            <td class="lb">{{ $L('semester') }}<span class="lb-id">Semester</span></td>
            <td class="isi"><span class="arab">{{ DiniyahArab::semesterArab($periode?->semester) }}</span> ({{ DiniyahArab::semesterAngka($periode?->semester) }})</td>
            <td class="lb">{{ $L('tahun') }}<span class="lb-id">Tahun ajaran</span></td>
            <td class="isi">{{ DiniyahArab::angka($tahunHijriah) }} / {{ DiniyahArab::angka($periode->tahun_ajaran ?? \App\Models\DiniyahPeriode::tahunAjaranKalender()) }} م</td>
        </tr>
    </table>

    {{-- A. NILAI PER MATA PELAJARAN --}}
    <div class="blok">
        <h2><span class="nomor">أ</span>{{ $L('hasil_belajar') }}<span>Nilai mata pelajaran kajian diniyah</span></h2>

        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 34px;">م<span>No</span></th>
                    <th>{{ $L('mapel') }}<span>Mata pelajaran</span></th>
                    <th style="width: 70px;">{{ $L('nilai') }}<span>Nilai</span></th>
                    <th style="width: 120px;">{{ $L('predikat') }}<span>Predikat</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($daftarNilai as $i => $baris)
                    <tr>
                        <td class="tengah angka">{{ DiniyahArab::angka($i + 1) }}</td>
                        <td>
                            <span class="arab nama-mapel">{{ $baris['mapel']->nama_arab ?: $baris['mapel']->nama }}</span>
                            <span class="mapel-id">{{ $baris['mapel']->nama }}</span>
                        </td>
                        <td class="tengah angka">{{ $baris['nilai'] !== null ? DiniyahArab::angka($baris['nilai']) : '—' }}</td>
                        <td class="tengah predikat">
                            {{ $baris['arab'] ?: '—' }}
                            @if($baris['nilai'] !== null)
                                <span class="predikat-id">{{ DiniyahArab::predikatIndonesia($baris['nilai']) }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="tengah" style="font-size: 12px; font-weight: 700; color: #64748b;">
                            Belum ada mata pelajaran diniyah untuk kelas {{ $s->kelas }}.
                        </td>
                    </tr>
                @endforelse
                <tr class="baris-jumlah">
                    <td colspan="2" class="arab" style="font-size: 15px; text-align: right;">{{ $L('jumlah') }}</td>
                    <td class="tengah angka">{{ $nilai['rata'] !== null ? DiniyahArab::angka($nilai['rata']) : '—' }}</td>
                    <td class="predikat">
                        {{ $nilai['rata'] !== null ? DiniyahArab::predikatArab($nilai['rata']) : '—' }}
                        @if($nilai['rata'] !== null)
                            <span class="predikat-id">{{ DiniyahArab::predikatIndonesia($nilai['rata']) }}</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- B. KEHADIRAN — hanya bila saklar periode menyalakannya (sistem absensi belum mapan) --}}
    @if($tampilkanKehadiran)
        <div class="blok">
            <h2><span class="nomor">ب</span>{{ $L('kehadiran') }}<span>Rekap kehadiran (dihitung dari absensi pertemuan)</span></h2>

            <div>
                <table class="tabel">
                    <tbody>
                        <tr>
                            <td class="arab kehadiran-lb">{{ $L('hadir') }} <span class="kehadiran-id">(Hadir)</span></td>
                            <td class="tengah angka" style="width: 70px;">{{ DiniyahArab::angka($rekap['hadir']) }}</td>
                        </tr>
                        <tr>
                            <td class="arab kehadiran-lb">{{ $L('sakit') }} <span class="kehadiran-id">(Sakit)</span></td>
                            <td class="tengah angka">{{ DiniyahArab::angka($rekap['sakit']) }}</td>
                        </tr>
                        <tr>
                            <td class="arab kehadiran-lb">{{ $L('izin') }} <span class="kehadiran-id">(Izin)</span></td>
                            <td class="tengah angka">{{ DiniyahArab::angka($rekap['izin']) }}</td>
                        </tr>
                        <tr>
                            <td class="arab kehadiran-lb">{{ $L('alpa') }} <span class="kehadiran-id">(Alpa)</span></td>
                            <td class="tengah angka">{{ DiniyahArab::angka($rekap['alpa']) }}</td>
                        </tr>
                        <tr class="baris-jumlah">
                            <td class="arab kehadiran-lb">{{ $L('total_pertemuan') }} <span class="kehadiran-id">(Jumlah pertemuan)</span></td>
                            <td class="tengah angka">{{ DiniyahArab::angka($rekap['terjadwal'] ?? $rekap['total']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- PEMBINAAN KHUSUS — pengganti sementara rekap kehadiran --}}
    @if($pembinaan->isNotEmpty())
    <div class="blok">
        <h2><span class="nomor">{{ $tampilkanKehadiran ? 'ج' : 'ب' }}</span>{{ $L('pembinaan') }}<span>Pembinaan khusus (jam perbaikan bacaan Al-Qur'an)</span></h2>

        <table class="tabel">
            <tbody>
                @foreach($pembinaan as $i => $binaan)
                    <tr>
                        <td class="tengah angka" style="width: 34px;">{{ DiniyahArab::angka($i + 1) }}</td>
                        <td>
                            @if($binaan->judul)
                                <span dir="auto" class="binaan-judul">{{ $binaan->judul }}</span>
                            @endif
                            @if($binaan->keterangan)
                                <span dir="auto" class="binaan-ket">{{ $binaan->keterangan }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- C. TANDA TANGAN — hanya Kepala Kulliyyat Diiniyyah --}}
    <div class="ttd tunggal">
        <div>
            <p class="peran">{{ $L('kepala_diniyah') }}</p>
            <p class="peran-id">Kepala Kulliyyat Diiniyyah</p>
            <div class="ruang"></div>
            @php
                $arabNama = trim((string) optional($pengaturan)->kepala_diniyah_nama_arab);
                $arabGelar = trim((string) optional($pengaturan)->kepala_diniyah_gelar_arab);
                // Gelar menempel di samping nama setelah koma (bukan baris kedua).
                $arabPenuh = $arabNama . ($arabNama !== '' && $arabGelar !== '' ? '، ' . $arabGelar : '');
            @endphp
            @if($arabNama !== '')
                <p class="nama arab">{{ $arabPenuh }}</p>
            @else
                <p class="nama">{{ optional($kepalaDiniyah)->nama ?? '...............................' }}</p>
            @endif
            @if(! empty($kepalaDiniyah->nipa))
                <p class="ttd-nipa">NIPA: {{ $kepalaDiniyah->nipa }}</p>
            @endif
        </div>
    </div>

</div>
</body>
</html>
