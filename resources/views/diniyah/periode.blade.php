<x-app-layout>
    @include('diniyah._gaya')
    <div class="dk-wrap">
        <div class="dk-tumpuk">
            @include('diniyah._kepala', [
                'judul' => 'Periode Penilaian Diniyah',
                'keterangan' => 'Hanya satu periode boleh terbuka supaya angka rapor tidak bercampur. Dibuka/ditutup Kepala Diniyah.',
                'tab' => 'periode',
                'periode' => $aktif,
            ])

            <div class="dk-kartu">
                <h2>Tambah periode</h2>
                <form method="POST" action="{{ route('diniyah.periode.simpan') }}" class="dk-kisi dua">
                    @csrf
                    <label class="dk-lbl dk-lebar">
                        <span>Nama periode</span>
                        <input name="nama" required value="{{ old('nama', $usulanNama) }}" class="dk-kendali">
                    </label>
                    <label class="dk-lbl">
                        <span>Tahun ajaran</span>
                        <input name="tahun_ajaran" value="{{ old('tahun_ajaran', $usulanTahun) }}" class="dk-kendali">
                    </label>
                    <label class="dk-lbl">
                        <span>Semester</span>
                        <select name="semester" class="dk-kendali">
                            @foreach($semesterList as $kode => $label)
                                <option value="{{ $kode }}" @selected(\App\Models\DiniyahPeriode::semesterKalender() === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="dk-lbl">
                        <span>Tanggal mulai belajar</span>
                        <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $usulanMulai) }}" class="dk-kendali">
                    </label>
                    <label class="dk-lbl">
                        <span>Tanggal selesai semester</span>
                        <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $usulanSelesai) }}" class="dk-kendali">
                    </label>
                    <label class="dk-lbl dk-lebar">
                        <span>Tahun hijriah (kop rapor)</span>
                        <input name="tahun_hijriah" value="{{ old('tahun_hijriah', $usulanHijriah) }}" class="dk-kendali">
                    </label>
                    <div class="dk-lebar">
                        <button class="dk-tombol utama">Simpan periode</button>
                        <p class="dk-bantu">Tanggal mulai &amp; selesai boleh disunting belakangan; tanpa keduanya target pertemuan belum bisa dihitung.</p>
                    </div>
                </form>
            </div>

            <div class="dk-kartu">
                <h2>Daftar periode <span class="dk-ket">Periode terbuka = tujuan penilaian &amp; absensi yang sedang berjalan.</span></h2>
                @forelse($periode as $p)
                    @php
                        $kal = $kalender[$p->id] ?? null;
                    @endphp
                    <div class="dk-item {{ $p->terbuka ? 'buka' : '' }}">
                        <div style="min-width:0">
                            <p style="margin:0; font-size:14px; font-weight:800; color:#1e293b">{{ $p->label() }}</p>
                            <p class="dk-meta" style="margin:4px 0 0">
                                {{ $semesterList[$p->semester] ?? $p->semester }}
                                @if($p->tahun_hijriah) · {{ $p->tahun_hijriah }} @endif
                                @if($p->dibuka_pada) · dibuka {{ $p->dibuka_pada->format('d/m/Y H:i') }} @endif
                                @if($p->ditutup_pada) · ditutup {{ $p->ditutup_pada->format('d/m/Y H:i') }} @endif
                            </p>
                            <p class="dk-meta" style="margin:4px 0 0">
                                @if($kal && $kal->rentang)
                                    Kalender: {{ $kal->rentang }} · {{ $kal->pekan }} pekan efektif · {{ $kal->libur->count() }} hari libur
                                @else
                                    <strong style="color:#b45309">Kalender semester belum diisi</strong>
                                @endif
                                · <strong style="color:{{ $p->tampilkan_kehadiran ? '#166534' : '#b45309' }}">Rekap kehadiran {{ $p->tampilkan_kehadiran ? 'tampil' : 'tidak tampil' }} di rapor</strong>
                            </p>
                        </div>
                        <div style="display:flex; align-items:center; gap:8px">
                            <span style="display:inline-block; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:800; border:1px solid {{ $p->terbuka ? '#bbf7d0' : '#e2e8f0' }}; background:{{ $p->terbuka ? '#dcfce7' : '#f8fafc' }}; color:{{ $p->terbuka ? '#166534' : '#475569' }}">{{ $p->terbuka ? 'TERBUKA' : 'TERTUTUP' }}</span>
                            <form method="POST" action="{{ route('diniyah.periode.kehadiran', $p->id) }}">
                                @csrf @method('PATCH')
                                <label class="dk-cip" title="Centang bila rekap absensi sudah siap ditampilkan di rapor">
                                    <input type="checkbox" name="tampilkan_kehadiran" value="1" @checked($p->tampilkan_kehadiran) onchange="this.form.submit()">
                                    <span style="text-transform:none; letter-spacing:0; color:inherit; font-size:12px; font-weight:700; margin:0">Kehadiran di rapor</span>
                                </label>
                            </form>
                            <form method="POST" action="{{ $p->terbuka ? route('diniyah.periode.tutup', $p->id) : route('diniyah.periode.buka', $p->id) }}">
                                @csrf @method('PATCH')
                                <button class="dk-tombol {{ $p->terbuka ? 'sekunder' : 'hijau' }}">{{ $p->terbuka ? 'Tutup' : 'Buka' }}</button>
                            </form>
                        </div>

                        {{-- Kalender & libur (tanpa JS) --}}
                        <details style="flex-basis:100%">
                            <summary style="cursor:pointer; font-size:12.5px; font-weight:800; color:#1f3a5f; padding:8px 0">
                                📅 Atur kalender &amp; hari libur
                            </summary>

                            <form method="POST" action="{{ route('diniyah.periode.kalender', $p->id) }}" class="dk-kisi dua" style="margin-top:8px">
                                @csrf @method('PATCH')
                                <label class="dk-lbl">
                                    <span>Tanggal mulai belajar</span>
                                    <input type="date" name="tanggal_mulai" required value="{{ $p->tanggal_mulai?->toDateString() }}" class="dk-kendali">
                                </label>
                                <label class="dk-lbl">
                                    <span>Tanggal selesai semester</span>
                                    <input type="date" name="tanggal_selesai" required value="{{ $p->tanggal_selesai?->toDateString() }}" class="dk-kendali">
                                </label>
                                <div class="dk-lebar">
                                    <button class="dk-tombol utama">Simpan kalender</button>
                                </div>
                            </form>

                            <form method="POST" action="{{ route('diniyah.periode.libur.tambah', $p->id) }}" class="dk-kisi dua" style="margin-top:12px">
                                @csrf
                                <label class="dk-lbl">
                                    <span>Tambahkan hari libur</span>
                                    <input type="date" name="tanggal" required class="dk-kendali">
                                </label>
                                <label class="dk-lbl">
                                    <span>Keterangan (opsional)</span>
                                    <input name="keterangan" placeholder="mis. libur semester / ujian" class="dk-kendali">
                                </label>
                                <div class="dk-lebar">
                                    <button class="dk-tombol sekunder">Tandai libur</button>
                                    <span class="dk-bantu">Tanggal libur tidak dihitung sebagai pertemuan yang seharusnya ada.</span>
                                </div>
                            </form>

                            <div class="dk-cari" style="margin-top:10px">
                                @forelse(($kal->libur ?? collect()) as $lb)
                                    <form method="POST" action="{{ route('diniyah.periode.libur.hapus', [$p->id, $lb->id]) }}" style="display:inline">
                                        @csrf @method('DELETE')
                                        <button class="dk-tombol sekunder" title="Keluarkan dari daftar libur">
                                            {{ $lb->tanggal->format('d/m/Y') }}
                                            @if($lb->keterangan) · {{ $lb->keterangan }} @endif
                                            ✕
                                        </button>
                                    </form>
                                @empty
                                    <span class="dk-bantu" style="margin:0">Belum ada hari libur.</span>
                                @endforelse
                            </div>
                        </details>
                    </div>
                @empty
                    <div class="dk-kosong">
                        <span class="dk-ikon">🗓️</span>
                        Belum ada periode.<br>Buat periode pertama di formulir di atas supaya penilaian &amp; absensi bisa dimulai.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
