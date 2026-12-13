<x-app-layout>
    @include('diniyah._gaya')
    <div class="dk-wrap">
        <div class="dk-tumpuk">
            @include('diniyah._kepala', [
                'judul' => 'Ledger Nilai per Angkatan',
                'keterangan' => 'Rekap nilai seluruh santri satu angkatan beserta urutan peringkatnya. Angkatan diturunkan otomatis dari tingkat dan tahun ajaran.',
                'tab' => 'ledger',
            ])

            <div class="dk-kartu">
                <form method="GET" action="{{ route('diniyah.ledger') }}" class="dk-kisi empat">
                    <label class="dk-lbl">
                        <span>Periode</span>
                        <select name="periode" onchange="this.form.submit()" class="dk-kendali">
                            @forelse($periodeList as $p)
                                <option value="{{ $p->id }}" @selected($periode && $periode->id === $p->id)>{{ $p->label() }}{{ $p->terbuka ? ' (terbuka)' : '' }}</option>
                            @empty
                                <option value="">— belum ada periode —</option>
                            @endforelse
                        </select>
                    </label>

                    <label class="dk-lbl">
                        <span>Angkatan</span>
                        <select name="angkatan" onchange="this.form.submit()" class="dk-kendali">
                            <option value="">Semua angkatan</option>
                            @foreach($daftarAngkatan as $ang => $jml)
                                <option value="{{ $ang }}" @selected($angkatFilter === (string) $ang)>{{ $ang }} · {{ $jml }} santri</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="dk-lbl">
                        <span>Cara hitung</span>
                        <select name="cara" onchange="this.form.submit()" class="dk-kendali">
                            <option value="nol" @selected($cara === 'nol')>Kosong = 0 (dorong lengkap)</option>
                            <option value="abaikan" @selected($cara === 'abaikan')>Abaikan yang kosong</option>
                        </select>
                    </label>

                    <label class="dk-lbl">
                        <span>Tampilan</span>
                        <select name="tampil" onchange="this.form.submit()" class="dk-kendali">
                            <option value="ringkas" @selected($tampil === 'ringkas')>Ringkas</option>
                            <option value="rinci" @selected($tampil === 'rinci')>Rinci per mapel</option>
                        </select>
                    </label>
                </form>

                <div class="dk-baris-kendali" style="margin-top:12px">
                    <a href="{{ route('diniyah.ledger.ekspor', request()->query()) }}" class="dk-tombol sekunder">⬇ Unduh CSV</a>
                    <a href="{{ route('diniyah.ledger.cetak', request()->query()) }}" target="_blank" rel="noopener" class="dk-tombol sekunder">🖨 Cetak</a>
                    <span class="dk-hitung" style="margin-left:auto">{{ $totalSantri }} santri · {{ $cara === 'nol' ? 'nilai kosong dihitung 0' : 'nilai kosong diabaikan' }}</span>
                </div>
            </div>

            @forelse($grup as $g)
                @php
                    $ringkas = $g['ringkas'];
                    $terkunci = ! empty($g['terkunci']);
                    $ledger = $g['ledger'] ?? null;
                    $mapelGrup = $g['mapel'] ?? [];
                @endphp

                <div class="dk-kartu">
                    <h2>
                        Angkatan {{ $g['angkatan'] }}
                        @if($terkunci)
                            <span class="ldg-lencana kunci">🔒 angka dikunci</span>
                        @else
                            <span class="ldg-lencana sementara">sementara</span>
                        @endif
                        <span class="dk-ket">
                            {{ $ringkas['santri'] }} santri ·
                            rata-rata {{ $ringkas['rata'] !== null ? number_format($ringkas['rata'], 1, ',', '.') : '—' }} ·
                            tertinggi {{ $ringkas['tertinggi'] ?? '—' }} ·
                            {{ $ringkas['belum_lengkap'] }} belum lengkap
                        </span>
                    </h2>

                    @if($terkunci && $ledger)
                        <p class="dk-bantu" style="margin-bottom:10px">
                            Dikunci {{ optional($ledger->dibuat_pada)->format('d/m/Y H:i') }} oleh {{ $ledger->pembuat->name ?? 'petugas' }}.
                            Nilai yang dikoreksi sesudah ini tidak mengubah angka di bawah sampai ditekan “Hitung ulang”.
                        </p>
                    @elseif($periode && $periode->terbuka)
                        <p class="dk-bantu" style="margin-bottom:10px">
                            Periode masih terbuka — angka di bawah bergerak mengikuti nilai terbaru. Kunci setelah penilaian selesai.
                        </p>
                    @endif

                    @if($cara === 'nol' && $ringkas['belum_lengkap'] > 0)
                        <p class="ldg-ingat">
                            ⚠️ {{ $ringkas['belum_lengkap'] }} dari {{ $ringkas['santri'] }} santri belum lengkap.
                            Karena nilai kosong dihitung 0, rata-rata angkatan masih rendah sampai semua mapel terisi —
                            lengkapi di menu <strong>Nilai</strong>, atau ubah cara hitung ke “Abaikan yang kosong”.
                        </p>
                    @endif

                    <div class="dk-angka-baris" style="margin-bottom:14px">
                        <div class="dk-angka"><b>{{ $ringkas['santri'] }}</b><span>Santri</span></div>
                        <div class="dk-angka hijau"><b>{{ $ringkas['rata'] !== null ? number_format($ringkas['rata'], 1, ',', '.') : '—' }}</b><span>Rata-rata angkatan</span></div>
                        <div class="dk-angka"><b>{{ $ringkas['tertinggi'] ?? '—' }}</b><span>Nilai tertinggi</span></div>
                        <div class="dk-angka {{ $ringkas['belum_lengkap'] > 0 ? 'ingat' : 'hijau' }}"><b>{{ $ringkas['belum_lengkap'] }}</b><span>Belum lengkap</span></div>
                    </div>

                    @php
                        $kolomMapel = $tampil === 'rinci' ? $mapelGrup : [];
                    @endphp

                    {{-- ===== Desktop: tabel ===== --}}
                    <div class="dk-saja-lebar">
                        <div class="dk-tabel-bungkus">
                            <table class="dk-tabel" style="{{ $kolomMapel ? 'min-width:1100px' : 'min-width:760px' }}">
                                <thead>
                                    <tr>
                                        <th class="dk-tengah" style="width:48px">No</th>
                                        <th>Nama santri</th>
                                        <th class="dk-tengah" style="width:64px">Kelas</th>
                                        @foreach($kolomMapel as $m)
                                            <th class="dk-tengah" title="{{ $m['nama'] }}">{{ \Illuminate\Support\Str::limit($m['nama'], 9, '') }}</th>
                                        @endforeach
                                        <th class="dk-tengah" style="width:78px">Terisi</th>
                                        <th class="dk-kanan" style="width:78px">Jumlah</th>
                                        <th class="dk-tengah" style="width:70px">Rata²</th>
                                        <th class="dk-tengah" style="width:120px">Predikat</th>
                                        <th class="dk-tengah" style="width:80px">Peringkat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($g['baris'] as $i => $b)
                                        <tr>
                                            <td class="dk-nomor">{{ $i + 1 }}</td>
                                            <td class="nama">
                                                {{ $b['nama'] }}
                                                @if(! $b['lengkap'] && $b['terisi'] < $b['jumlah_mapel'])
                                                    <span class="ldg-cip">belum lengkap</span>
                                                @endif
                                            </td>
                                            <td class="dk-tengah">{{ $b['kelas'] }}</td>
                                            @foreach($kolomMapel as $m)
                                                <td class="dk-tengah {{ ($b['rincian'][$m['id']] ?? null) === null ? 'ldg-kosong' : '' }}">
                                                    {{ $b['rincian'][$m['id']] ?? '·' }}
                                                </td>
                                            @endforeach
                                            <td class="dk-tengah">{{ $b['terisi'] }}/{{ $b['jumlah_mapel'] }}</td>
                                            <td class="dk-kanan">{{ $b['jumlah_nilai'] }}</td>
                                            <td class="dk-tengah"><strong>{{ $b['rata'] ?? '—' }}</strong></td>
                                            <td class="dk-tengah">
                                                @if($b['predikat'])
                                                    <span class="dk-arab" style="display:block">{{ $b['predikat'] }}</span>
                                                    <span style="font-size:10.5px; color:#94a3b8">{{ $b['predikat_id'] }}</span>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td class="dk-tengah">
                                                @if($bolehPeringkat && $b['peringkat'])
                                                    <span class="ldg-rank {{ $b['peringkat'] <= 3 ? 'atas' : '' }}">{{ $b['peringkat'] }}</span>
                                                @else
                                                    <span class="ldg-kosong">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- ===== HP: kartu ===== --}}
                    <div class="dk-saja-hp">
                        @foreach($g['baris'] as $i => $b)
                            <div class="dk-baris-santri ldg-kartu">
                                <div class="ldg-kartu-atas">
                                    <p class="dk-nama">{{ $i + 1 }}. {{ $b['nama'] }}</p>
                                    @if($bolehPeringkat && $b['peringkat'])
                                        <span class="ldg-rank {{ $b['peringkat'] <= 3 ? 'atas' : '' }}">#{{ $b['peringkat'] }}</span>
                                    @endif
                                </div>
                                <p class="dk-meta" style="margin-top:4px">
                                    <span class="dk-pil">{{ $b['kelas'] }}</span>
                                    &nbsp;Terisi {{ $b['terisi'] }}/{{ $b['jumlah_mapel'] }}
                                    &nbsp;· Jumlah {{ $b['jumlah_nilai'] }}
                                    &nbsp;· Rata² <strong style="color:#1e293b">{{ $b['rata'] ?? '—' }}</strong>
                                </p>
                                @if($b['predikat'])
                                    <p class="dk-meta" style="margin-top:4px">Predikat: <span class="dk-arab">{{ $b['predikat'] }}</span> · {{ $b['predikat_id'] }}</p>
                                @endif
                                @if($tampil === 'rinci' && $kolomMapel)
                                    <p class="dk-meta" style="margin-top:6px">
                                        @foreach($kolomMapel as $m)
                                            {{ $m['nama'] }}: <strong>{{ $b['rincian'][$m['id']] ?? '·' }}</strong>@if(! $loop->last) &nbsp;·&nbsp; @endif
                                        @endforeach
                                    </p>
                                @endif
                                @if(! $b['lengkap'])
                                    <p class="dk-meta" style="margin-top:6px; color:#b45309">Nilai belum lengkap — {{ $b['jumlah_mapel'] - $b['terisi'] }} mapel kosong.</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if(! $bolehPeringkat)
                        <p class="dk-bantu" style="margin-top:10px">Peringkat hanya ditampilkan untuk Kepala Diniyah, Kepala Sekolah, dan Super Admin.</p>
                    @endif

                    @if($bolehKunci)
                        <div class="dk-baris-kendali" style="margin-top:12px">
                            @if($terkunci && $ledger)
                                <form method="POST" action="{{ route('diniyah.ledger.buka', $ledger->id) }}" onsubmit="return confirm('Buka kunci? Angka kembali mengikuti nilai terbaru.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dk-tombol sekunder">🔓 Buka kunci</button>
                                </form>
                                <form method="POST" action="{{ route('diniyah.ledger.kunci') }}">
                                    @csrf
                                    <input type="hidden" name="periode_id" value="{{ $periode?->id }}">
                                    <input type="hidden" name="angkatan" value="{{ $g['angkatan'] }}">
                                    <input type="hidden" name="cara" value="{{ $cara }}">
                                    <button type="submit" class="dk-tombol utama">🔄 Hitung ulang &amp; kunci</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('diniyah.ledger.kunci') }}" onsubmit="return confirm('Kunci angka angkatan ini? Angka tidak berubah sampai dihitung ulang.')">
                                    @csrf
                                    <input type="hidden" name="periode_id" value="{{ $periode?->id }}">
                                    <input type="hidden" name="angkatan" value="{{ $g['angkatan'] }}">
                                    <input type="hidden" name="cara" value="{{ $cara }}">
                                    <button type="submit" class="dk-tombol utama">🔒 Kunci angka angkatan ini</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="dk-kartu">
                    <p class="dk-kosong">
                        <span class="dk-ikon">📒</span>
                        Belum ada santri aktif pada angkatan ini untuk periode yang dipilih.
                    </p>
                </div>
            @endforelse
        </div>
    </div>

    <style>
        .ldg-lencana { display: inline-block; margin-left: 6px; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; vertical-align: middle; }
        .ldg-lencana.kunci { background: #e0e7ff; color: #3730a3; }
        .ldg-lencana.sementara { background: #fef3c7; color: #92400e; }
        .ldg-rank { display: inline-flex; align-items: center; justify-content: center; min-width: 26px; height: 26px; padding: 0 6px; border-radius: 8px; background: #f1f5f9; color: #334155; font-size: 12px; font-weight: 800; }
        .ldg-rank.atas { background: #1f3a5f; color: #fff; }
        .ldg-cip { margin-left: 6px; padding: 1px 6px; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: 9.5px; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; white-space: nowrap; }
        .ldg-kosong { color: #cbd5e1; }
        .ldg-kartu-atas { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
        .ldg-ingat { margin: 0 0 12px; padding: 10px 12px; border-radius: 11px; background: #fffbeb; border: 1px solid #fcd34d; color: #92400e; font-size: 11.5px; font-weight: 600; line-height: 1.55; }
    </style>
</x-app-layout>
