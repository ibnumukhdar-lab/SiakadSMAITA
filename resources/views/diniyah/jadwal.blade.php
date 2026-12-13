<x-app-layout>
    @include('diniyah._gaya')
    <div class="dk-wrap">
        <div class="dk-tumpuk">
            @include('diniyah._kepala', [
                'judul' => 'Jadwal Kajian Diniyah',
                'keterangan' => 'Slot mingguan tiap mapel (hari + jam ke). Dari jadwal ini dan kalender semester, sistem menyusun pertemuan yang seharusnya ada.',
                'tab' => 'jadwal',
            ])

            {{-- Kalender & susun --}}
            <div class="dk-kartu">
                <h2>
                    Kalender semester
                    <span class="dk-ket">Pertemuan disusun dari jadwal × kalender, melewati hari libur. Bisa diulang kapan saja tanpa menghapus absensi yang sudah ada.</span>
                </h2>

                @if(! $periode)
                    <div class="dk-kosong">
                        <span class="dk-ikon">🗓️</span>
                        Belum ada periode diniyah. Buat dulu di tab <strong>Periode</strong>.
                    </div>
                @elseif(! $periode->punyaKalender())
                    <div class="dk-pesan galat">
                        Periode {{ $periode->label() }} belum punya kalender (tanggal mulai &amp; selesai), jadi target pertemuan belum bisa dihitung.
                    </div>
                    <div class="dk-cari" style="margin-top:10px">
                        <a href="{{ route('diniyah.periode') }}" class="dk-tombol utama">Atur kalender di tab Periode</a>
                    </div>
                @else
                    <div class="dk-angka-baris">
                        <div class="dk-angka">
                            <b>{{ $periode->rentang() }}</b>
                            <span>Kalender semester</span>
                        </div>
                        <div class="dk-angka">
                            <b>{{ $periode->pekanEfektif() }}</b>
                            <span>Pekan efektif</span>
                        </div>
                        <div class="dk-angka {{ $totalSlot === 0 ? 'ingat' : '' }}">
                            <b>{{ $totalSlot }}</b>
                            <span>Slot jadwal</span>
                        </div>
                        <div class="dk-angka {{ $totalTidakBerjadwal > 0 ? 'ingat' : 'hijau' }}">
                            <b>{{ $totalTidakBerjadwal }}</b>
                            <span>Mapel tanpa jadwal</span>
                        </div>
                    </div>

                    @if($totalSlot > 0)
                        <form method="POST" action="{{ route('diniyah.jadwal.susun') }}" class="dk-cari" style="margin-top:12px">
                            @csrf
                            <input type="hidden" name="periode" value="{{ $periode->id }}">
                            <button class="dk-tombol hijau">Susun / perbarui pertemuan semester</button>
                            <span class="dk-bantu" style="margin:0">Menambah pertemuan yang belum ada; pertemuan yang sudah berisi absensi tidak disentuh.</span>
                        </form>
                    @else
                        <p class="dk-bantu">Belum ada slot jadwal. Tambahkan dulu satu slot di bawah, lalu tekan Susun.</p>
                    @endif
                @endif
            </div>

            {{-- Isi jadwal borongan --}}
            <div class="dk-kartu">
                <h2>
                    Isi jadwal sekaligus
                    <span class="dk-ket">Isi hari &amp; jam untuk banyak mapel lalu simpan sekali. Pilihan jam: 04.30 (ba'da Subuh), 16.30 (ba'da Ashar), dan 19.30 (ba'da Isya). Baris yang dikosongkan dianggap belum dijadwalkan.</span>
                </h2>

                <form method="POST" action="{{ route('diniyah.jadwal.borongan') }}">
                    @csrf
                    @foreach($ringkas as $r)
                        <div class="dk-item" style="margin-top:10px">
                            <div style="min-width:0; flex:1 1 200px">
                                <p style="margin:0; font-size:13.5px; font-weight:800; color:#1e293b">{{ $r->mapel->nama }}</p>
                                <p class="dk-meta" style="margin:2px 0 0">{{ $r->mapel->guruTampil() }}</p>
                                <p class="dk-meta" style="margin:2px 0 0">
                                    {{ implode(', ', $r->mapel->daftarKelas()) }}
                                    @if($r->slot->isNotEmpty())
                                        · {{ $r->slot->map(fn ($s) => $s->label())->implode('; ') }}
                                    @endif
                                </p>
                            </div>
                            <label class="dk-lbl" style="width:150px">
                                <span>Hari</span>
                                <select name="hari[{{ $r->mapel->id }}]" class="dk-kendali dk-kecil">
                                    <option value="">— belum dijadwalkan —</option>
                                    @foreach($hariList as $kode => $nama)
                                        <option value="{{ $kode }}">{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="dk-lbl" style="width:96px">
                                <span>Kelas</span>
                                <select name="kelas[{{ $r->mapel->id }}]" class="dk-kendali dk-kecil">
                                    <option value="">semua</option>
                                    @foreach($r->mapel->daftarKelas() as $k)
                                        <option value="{{ $k }}">{{ $k }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="dk-lbl" style="width:96px">
                                <span>Jam</span>
                                <select name="jam_ke[{{ $r->mapel->id }}]" class="dk-kendali dk-kecil">
                                    <option value="">—</option>
                                    @foreach(\App\Models\DiniyahJadwal::WAKTU as $kode => $waktu)
                                        <option value="{{ $kode }}">{{ $waktu }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <input type="hidden" name="mapel_id[{{ $r->mapel->id }}]" value="{{ $r->mapel->id }}">
                        </div>
                    @endforeach

                    @if($ringkas->isEmpty())
                        <div class="dk-kosong">Belum ada mata pelajaran aktif — tetapkan dulu di tab <strong>Mata Pelajaran</strong>.</div>
                    @else
                        <div class="dk-bar">
                            <span class="dk-bantu" style="margin:0">{{ $ringkas->count() }} mata pelajaran · slot terisi: {{ $totalSlot }}</span>
                            <div class="dk-cari">
                                <button class="dk-tombol utama">Simpan jadwal sekaligus</button>
                            </div>
                        </div>
                    @endif
                </form>
            </div>

            {{-- Tambah slot --}}
            <div class="dk-kartu">
                <h2>Tambah satu slot tambahan <span class="dk-ket">Dipakai bila satu mapel punya lebih dari satu pertemuan per pekan.</span></h2>
                <form method="POST" action="{{ route('diniyah.jadwal.simpan') }}" class="dk-kisi empat">
                    @csrf
                    <label class="dk-lbl dk-span2">
                        <span>Mata pelajaran</span>
                        <select name="mapel_id" required class="dk-kendali">
                            @foreach($ringkas as $r)
                                <option value="{{ $r->mapel->id }}">{{ $r->mapel->nama }} ({{ implode(', ', $r->mapel->daftarKelas()) }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="dk-lbl">
                        <span>Kelas (opsional)</span>
                        <select name="kelas" class="dk-kendali">
                            <option value="">semua kelas mapel</option>
                            @foreach($kelasSemua as $k)
                                <option value="{{ $k }}">{{ $k }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="dk-lbl">
                        <span>Hari</span>
                        <select name="hari" required class="dk-kendali">
                            @foreach($hariList as $kode => $nama)
                                <option value="{{ $kode }}">{{ $nama }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="dk-lbl">
                        <span>Jam</span>
                        <select name="jam_ke" required class="dk-kendali">
                            @foreach(\App\Models\DiniyahJadwal::WAKTU as $kode => $waktu)
                                <option value="{{ $kode }}">{{ $waktu }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="dk-lebar">
                        <button class="dk-tombol utama">Tambah slot</button>
                    </div>
                </form>
                @if($ringkas->isEmpty())
                    <p class="dk-bantu">Belum ada mata pelajaran aktif — tetapkan dulu di tab <strong>Mata Pelajaran</strong>.</p>
                @endif
            </div>

            {{-- Daftar jadwal --}}
            <div class="dk-kartu">
                <h2>
                    Jadwal per mata pelajaran
                    <span class="dk-ket">Target = jumlah pertemuan seharusnya (slot × kalender, tanpa libur). Tersusun = pertemuan yang sudah dibuat.</span>
                </h2>

                @if($ringkas->isEmpty())
                    <div class="dk-kosong"><span class="dk-ikon">📚</span>Belum ada mata pelajaran aktif.</div>
                @else
                    {{-- HP --}}
                    <div class="dk-saja-hp">
                        @foreach($ringkas as $r)
                            <div class="dk-baris-santri">
                                <p class="dk-nama">{{ $r->mapel->nama }}</p>
                                <p class="dk-meta" style="margin-top:2px">{{ $r->mapel->guruTampil() }}</p>
                                <p class="dk-meta" style="margin-top:4px">
                                    <span class="dk-pil">{{ implode(', ', $r->mapel->daftarKelas()) }}</span>
                                    &nbsp; {{ $r->santri }} santri
                                </p>
                                <p class="dk-meta" style="margin-top:6px">
                                    Target {{ $r->target }} pertemuan · tersusun {{ $r->tersusun }}
                                </p>
                                <div class="dk-cari" style="margin-top:8px">
                                    @forelse($r->slot as $s)
                                        <form method="POST" action="{{ route('diniyah.jadwal.hapus', $s->id) }}" style="display:inline">
                                            @csrf @method('DELETE')
                                            <button class="dk-tombol sekunder" title="Hapus slot">{{ $s->label() }} ✕</button>
                                        </form>
                                    @empty
                                        <span class="dk-cip-status st-kosong">belum ada slot</span>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- layar lebar --}}
                    <div class="dk-saja-lebar">
                        <div class="dk-tabel-bungkus">
                            <table class="dk-tabel" style="min-width:860px">
                                <colgroup>
                                    <col><col style="width:90px"><col style="width:70px">
                                    <col><col style="width:90px"><col style="width:90px">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th>Mata pelajaran</th>
                                        <th class="dk-tengah">Kelas</th>
                                        <th class="dk-tengah">Santri</th>
                                        <th>Slot jadwal</th>
                                        <th class="dk-tengah">Target</th>
                                        <th class="dk-tengah">Tersusun</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($ringkas as $r)
                                        <tr>
                                            <td class="nama">
                                                {{ $r->mapel->nama }}
                                                <span style="display:block; font-size:11.5px; font-weight:600; color:#64748b">{{ $r->mapel->guruTampil() }}</span>
                                            </td>
                                            <td class="dk-tengah">{{ implode(', ', $r->mapel->daftarKelas()) }}</td>
                                            <td class="dk-tengah">{{ $r->santri }}</td>
                                            <td>
                                                <div class="dk-cari">
                                                    @forelse($r->slot as $s)
                                                        <form method="POST" action="{{ route('diniyah.jadwal.hapus', $s->id) }}" style="display:inline">
                                                            @csrf @method('DELETE')
                                                            <button class="dk-tombol sekunder" title="Hapus slot">{{ $s->label() }} ✕</button>
                                                        </form>
                                                    @empty
                                                        <span class="dk-cip-status st-kosong">belum ada slot</span>
                                                    @endforelse
                                                </div>
                                            </td>
                                            <td class="dk-tengah">{{ $r->target }}</td>
                                            <td class="dk-tengah">
                                                @if($r->target > 0 && $r->tersusun >= $r->target)
                                                    <span class="dk-cip-status st-hadir">{{ $r->tersusun }}</span>
                                                @elseif($r->target > 0 && $r->tersusun < $r->target)
                                                    <span class="dk-cip-status st-sakit">{{ $r->tersusun }} / {{ $r->target }}</span>
                                                @else
                                                    <span class="dk-cip-status st-kosong">{{ $r->tersusun }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
