<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ledger Nilai Diniyah{{ $periode ? ' · ' . $periode->label() : '' }}</title>
    <style>
        @page { size: A4 landscape; margin: 11mm 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Segoe UI", Tahoma, Arial, sans-serif; color: #0f172a; font-size: 10.5px; }
        .kop { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #1f3a5f; padding-bottom: 6px; margin-bottom: 8px; }
        .kop h1 { margin: 0; font-size: 15px; letter-spacing: .02em; }
        .kop h2 { margin: 2px 0 0; font-size: 12px; font-weight: 600; color: #334155; }
        .kop .ket { text-align: right; font-size: 9.5px; color: #475569; line-height: 1.5; }
        .grup { margin-bottom: 14px; page-break-inside: auto; }
        .grup + .grup { page-break-before: auto; }
        .grup h3 { margin: 0 0 4px; font-size: 11.5px; }
        .grup h3 span { font-weight: 600; color: #475569; font-size: 9.5px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; vertical-align: middle; }
        thead th { background: #eef2f7; font-size: 8.8px; text-transform: uppercase; letter-spacing: .04em; color: #334155; }
        tbody td { font-size: 10px; }
        tr { page-break-inside: avoid; }
        .c { text-align: center; }
        .r { text-align: right; }
        .nama { font-weight: 700; }
        .arab { font-family: "Amiri", "Traditional Arabic", serif; direction: rtl; }
        .kosong { color: #94a3b8; }
        .kaki { margin-top: 10px; display: flex; justify-content: space-between; font-size: 9px; color: #475569; }
        .tanda { margin-top: 26px; width: 220px; text-align: center; }
        .tanda .garis { margin-top: 34px; border-top: 1px solid #334155; padding-top: 3px; }
    </style>
</head>
<body onload="window.print()">

<div class="kop">
    <div>
        <h1>{{ $pengaturan->nama_sekolah ?? 'SMA IT ARAFAH' }}</h1>
        <h2>LEDGER NILAI KULLIYYAT DIINIYYAH{{ $periode ? ' · ' . $periode->label() : '' }}</h2>
    </div>
    <div class="ket">
        <div>Cara hitung: {{ $cara === 'nol' ? 'nilai kosong dihitung 0' : 'nilai kosong diabaikan' }}</div>
        <div>Dicetak: {{ now()->format('d/m/Y H:i') }}</div>
        @if($bolehPeringkat)<div>Peringkat: dihitung di dalam angkatan</div>@endif
    </div>
</div>

@forelse($grup as $g)
    @php $kolomMapel = $tampil === 'rinci' ? ($g['mapel'] ?? []) : []; @endphp
    <div class="grup">
        <h3>
            Angkatan {{ $g['angkatan'] }}
            <span>· {{ $g['ringkas']['santri'] }} santri · rata-rata {{ $g['ringkas']['rata'] !== null ? number_format($g['ringkas']['rata'], 1, ',', '.') : '—' }} · tertinggi {{ $g['ringkas']['tertinggi'] ?? '—' }} · {{ $g['ringkas']['belum_lengkap'] }} belum lengkap{{ ! empty($g['terkunci']) ? ' · ANGKA DIKUNCI' : '' }}</span>
        </h3>
        <table>
            <thead>
                <tr>
                    <th class="c" style="width:32px">No</th>
                    <th>Nama Santri</th>
                    <th class="c" style="width:40px">Kelas</th>
                    @foreach($kolomMapel as $m)
                        <th class="c" title="{{ $m['nama'] }}">{{ \Illuminate\Support\Str::limit($m['nama'], 10, '') }}</th>
                    @endforeach
                    <th class="c" style="width:52px">Terisi</th>
                    <th class="r" style="width:52px">Jumlah</th>
                    <th class="c" style="width:42px">Rata²</th>
                    <th class="c" style="width:86px">Predikat</th>
                    @if($bolehPeringkat)<th class="c" style="width:52px">Rank</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach($g['baris'] as $i => $b)
                    <tr>
                        <td class="c">{{ $i + 1 }}</td>
                        <td class="nama">{{ $b['nama'] }}</td>
                        <td class="c">{{ $b['kelas'] }}</td>
                        @foreach($kolomMapel as $m)
                            <td class="c {{ ($b['rincian'][$m['id']] ?? null) === null ? 'kosong' : '' }}">{{ $b['rincian'][$m['id']] ?? '·' }}</td>
                        @endforeach
                        <td class="c">{{ $b['terisi'] }}/{{ $b['jumlah_mapel'] }}</td>
                        <td class="r">{{ $b['jumlah_nilai'] }}</td>
                        <td class="c"><strong>{{ $b['rata'] ?? '—' }}</strong></td>
                        <td class="c">
                            @if($b['predikat'])
                                <span class="arab">{{ $b['predikat'] }}</span>
                            @else
                                —
                            @endif
                        </td>
                        @if($bolehPeringkat)<td class="c"><strong>{{ $b['peringkat'] ?? '—' }}</strong></td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@empty
    <p>Tidak ada data santri pada periode ini.</p>
@endforelse

<div class="kaki">
    <div>
        Angkatan diturunkan otomatis: tahun masuk santri, atau tahun awal tahun ajaran dikurangi (tingkat − 1).
    </div>
    <div class="tanda">
        <div>Kepala Diniyah</div>
        <div class="garis">&nbsp;</div>
    </div>
</div>

</body>
</html>
