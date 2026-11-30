<x-app-layout>
    @include('diniyah._gaya')
    <div class="dk-wrap">
        <div class="dk-tumpuk">
            @include('diniyah._kepala', [
                'judul' => 'Isi Absensi Kajian Diniyah',
                'keterangan' => 'Pilih kelas & mata pelajaran, lalu tandai kehadiran per sesi. Pertemuan sesi sudah dibuat otomatis dari jadwal semester.',
                'tab' => 'absensi',
            ])

            @if(! $terpilih)
                {{-- ============ DAFTAR KERJA ============ --}}
                <div class="dk-kartu">
                    <h2>
                        Daftar yang perlu diisi
                        <span class="dk-ket">Hanya mapel &amp; kelas yang ada santri dalam wewenang Anda. Angka = sesi yang sudah lewat.</span>
                    </h2>

                    @if(session('error'))
                        <div class="dk-pesan galat" style="margin-bottom:10px">{{ session('error') }}</div>
                    @endif

                    @if(empty($kerja))
                        <div class="dk-kosong">
                            <span class="dk-ikon">📋</span>
                            Belum ada mata pelajaran untuk Anda.<br>
                            Pastikan mapel sudah ditetapkan kelasnya di <a href="{{ route('diniyah.mapel') }}" style="color:#1f3a5f; font-weight:800">Mata Pelajaran</a>
                            dan Anda punya santri binaan (musyrif) atau wewenang penuh.
                        </div>
                    @else
                        {{-- HP --}}
                        <div class="dk-saja-hp">
                            @foreach($kerja as $k)
                                <div class="dk-baris-santri">
                                    <p class="dk-nama">{{ $k->mapel->nama }}</p>
                                    <p class="dk-meta" style="margin-top:2px">{{ $k->mapel->guruTampil() }}</p>
                                    <p class="dk-meta" style="margin-top:4px">
                                        <span class="dk-pil">Kelas {{ $k->kelas }}</span>
                                        &nbsp;{{ $k->santri }} santri
                                    </p>
                                    <p class="dk-meta" style="margin-top:6px">
                                        @if($k->persen === null)
                                            belum ada sesi yang lewat
                                        @elseif($k->kurang === 0)
                                            <span style="color:#15803d; font-weight:800">lengkap {{ $k->lengkap }}/{{ $k->lewat }} sesi</span>
                                        @else
                                            <span style="color:#b45309; font-weight:800">{{ $k->kurang }} sesi belum diisi</span>
                                            dari {{ $k->lewat }} sesi lewat · lengkap {{ $k->lengkap }}
                                        @endif
                                    </p>
                                    <div class="dk-cari" style="margin-top:10px">
                                        <a href="{{ route('diniyah.absensi', ['mapel' => $k->mapel->id, 'kelas' => $k->kelas]) }}" class="dk-tombol utama">Isi absensi</a>
                                        @if($k->kurang > 0)
                                            <form method="POST" action="{{ route('diniyah.absensi.semuaHadir') }}">
                                                @csrf
                                                <input type="hidden" name="mapel_id" value="{{ $k->mapel->id }}">
                                                <input type="hidden" name="kelas" value="{{ $k->kelas }}">
                                                <button class="dk-tombol hijau" title="Tandai hadir untuk semua sesi yang sudah lewat (catatan lama tidak ditimpa)">Isi cepat: semua hadir</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- layar lebar --}}
                        <div class="dk-saja-lebar">
                            <div class="dk-tabel-bungkus">
                                <table class="dk-tabel" style="min-width:900px">
                                    <colgroup>
                                        <col><col style="width:76px"><col style="width:76px">
                                        <col style="width:90px"><col style="width:150px"><col style="width:230px">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th>Mata pelajaran</th>
                                            <th class="dk-tengah">Kelas</th>
                                            <th class="dk-tengah">Santri</th>
                                            <th class="dk-tengah">Sesi lewat</th>
                                            <th class="dk-tengah">Progres</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($kerja as $k)
                                            <tr>
                                                <td class="nama">
                                                    {{ $k->mapel->nama }}
                                                    <span style="display:block; font-size:11.5px; font-weight:600; color:#64748b">{{ $k->mapel->guruTampil() }}</span>
                                                </td>
                                                <td class="dk-tengah">{{ $k->kelas }}</td>
                                                <td class="dk-tengah">{{ $k->santri }}</td>
                                                <td class="dk-tengah">{{ $k->lewat }}</td>
                                                <td class="dk-tengah">
                                                    @if($k->persen === null)
                                                        <span class="dk-cip-status st-kosong">belum ada</span>
                                                    @elseif($k->kurang === 0)
                                                        <span class="dk-cip-status st-hadir">lengkap {{ $k->lengkap }}/{{ $k->lewat }}</span>
                                                    @else
                                                        <span class="dk-cip-status st-sakit">{{ $k->lengkap }}/{{ $k->lewat }} · sisa {{ $k->kurang }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="dk-cari">
                                                        <a href="{{ route('diniyah.absensi', ['mapel' => $k->mapel->id, 'kelas' => $k->kelas]) }}" class="dk-tombol sekunder">Isi per sesi</a>
                                                        @if($k->kurang > 0)
                                                            <form method="POST" action="{{ route('diniyah.absensi.semuaHadir') }}">
                                                                @csrf
                                                                <input type="hidden" name="mapel_id" value="{{ $k->mapel->id }}">
                                                                <input type="hidden" name="kelas" value="{{ $k->kelas }}">
                                                                <button class="dk-tombol hijau">Semua hadir</button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="dk-kartu">
                    <h2>Cara mengisi paling cepat <span class="dk-ket">Dipakai bila absensi semester ini belum pernah diisi (mis. aplikasi baru dipakai menjelang rapor).</span></h2>
                    <ol style="margin:0; padding-left:20px; font-size:13px; color:#334155; line-height:1.9">
                        <li>Pilih satu baris di atas → <strong>Isi cepat: semua hadir</strong>. Semua santri Anda ditandai hadir untuk sesi yang sudah lewat (catatan yang sudah ada tidak ditimpa).</li>
                        <li>Buka <a href="{{ route('diniyah.absensi.rekap') }}" style="color:#1f3a5f; font-weight:800">Rekap Semester</a> → klik nama santri yang sering tidak hadir → ubah status sesi tertentu (sakit/izin/alpa).</li>
                        <li>Ulangi untuk mapel &amp; kelas lain. Sesi mendatang tidak diisi sekarang — akan muncul saat harinya lewat.</li>
                    </ol>
                    <p class="dk-bantu">Yang tidak diisi tetap dihitung <em>tidak tercatat</em> di rapor — tidak otomatis dianggap alpa.</p>
                </div>
            @else
                {{-- ============ SATU MAPEL & KELAS ============ --}}
                <div class="dk-kartu">
                    <form method="GET" action="{{ route('diniyah.absensi') }}" class="dk-kisi dua">
                        <label class="dk-lbl">
                            <span>Mata pelajaran</span>
                            <select name="mapel" onchange="this.form.submit()" class="dk-kendali">
                                @php $mapelKerja = collect($kerja)->unique(fn ($r) => $r->mapel->id); @endphp
                                @foreach($mapelKerja as $k)
                                    <option value="{{ $k->mapel->id }}" @selected($terpilih->id === $k->mapel->id)>{{ $k->mapel->nama }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="dk-lbl">
                            <span>Kelas</span>
                            <select name="kelas" onchange="this.form.submit()" class="dk-kendali">
                                @foreach(array_keys($santriMK[$terpilih->id]) as $k)
                                    <option value="{{ $k }}" @selected($kelas === (string) $k)>Kelas {{ $k }}</option>
                                @endforeach
                            </select>
                        </label>
                    </form>

                    <p class="dk-bantu">
                        {{ $terpilih->nama }} · Kelas {{ $kelas }} ·
                        {{ count($santriMK[$terpilih->id][$kelas]) }} santri ·
                        {{ $sesiList->count() }} sesi semester ini
                        @if($periode)
                            · periode {{ $periode->label() }}
                        @endif
                    </p>

                    <div class="dk-cari" style="margin-top:10px">
                        <a href="{{ route('diniyah.absensi') }}" class="dk-tombol sekunder">← Daftar mapel</a>
                        <form method="POST" action="{{ route('diniyah.absensi.semuaHadir') }}">
                            @csrf
                            <input type="hidden" name="mapel_id" value="{{ $terpilih->id }}">
                            <input type="hidden" name="kelas" value="{{ $kelas }}">
                            <button class="dk-tombol hijau" title="Tandai hadir untuk semua sesi yang sudah lewat; catatan lama tidak ditimpa">Isi cepat: semua hadir</button>
                        </form>
                    </div>
                </div>

                {{-- daftar sesi --}}
                <div class="dk-kartu">
                    <h2>
                        Daftar sesi
                        <span class="dk-ket">Klik "Isi" untuk membuka lembar absensi sesi itu. Angka = santri Anda yang sudah tercatat.</span>
                    </h2>

                    @if($sesiList->isEmpty())
                        <div class="dk-kosong">
                            <span class="dk-ikon">📅</span>
                            Belum ada sesi untuk mapel &amp; kelas ini.<br>
                            Sesi dibuat dari jadwal di tab <a href="{{ route('diniyah.jadwal') }}" style="color:#1f3a5f; font-weight:800">Jadwal</a>.
                        </div>
                    @else
                        <div class="dk-tabel-bungkus">
                            <table class="dk-tabel" style="min-width:760px">
                                <colgroup>
                                    <col style="width:52px"><col style="width:110px"><col style="width:80px">
                                    <col><col style="width:170px"><col style="width:90px">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="dk-tengah">No</th>
                                        <th>Tanggal</th>
                                        <th class="dk-tengah">Jam</th>
                                        <th>Status</th>
                                        <th class="dk-tengah">Tercatat</th>
                                        <th class="dk-kanan">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sesiList as $i => $p)
                                        @php
                                            $n = (int) ($tercatatSesi[$p->id] ?? 0);
                                            $butuh = count($santriMK[$terpilih->id][$kelas]);
                                            $lewat = $p->tanggal->lte($hariIni);
                                            $aktif = $pertemuan && $pertemuan->id === $p->id;
                                        @endphp
                                        <tr @if($aktif) style="background:#f2f6fb" @endif>
                                            <td class="dk-nomor">{{ $i + 1 }}</td>
                                            <td>{{ $p->tanggal->format('d/m/Y') }}</td>
                                            <td class="dk-tengah">{{ $p->jamLabel() }}</td>
                                            <td>
                                                @if(! $lewat)
                                                    <span class="dk-cip-status st-kosong">belum waktunya</span>
                                                @elseif($n >= $butuh)
                                                    <span class="dk-cip-status st-hadir">lengkap</span>
                                                @elseif($n > 0)
                                                    <span class="dk-cip-status st-sakit">sebagian</span>
                                                @else
                                                    <span class="dk-cip-status st-alpa">belum diisi</span>
                                                @endif
                                            </td>
                                            <td class="dk-tengah">{{ $n }} / {{ $butuh }}</td>
                                            <td class="dk-kanan">
                                                <a href="{{ route('diniyah.absensi', ['mapel' => $terpilih->id, 'kelas' => $kelas, 'pertemuan' => $p->id]) }}" class="dk-tombol {{ $aktif ? 'utama' : 'sekunder' }}">Isi</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- form absensi sesi --}}
                @if($pertemuan)
                    <form method="POST" action="{{ route('diniyah.absensi.simpan') }}" class="dk-kartu">
                        @csrf
                        <input type="hidden" name="pertemuan_id" value="{{ $pertemuan->id }}">

                        @php
                            $nomorSesi = $sesiList->search(fn ($p) => $p->id === $pertemuan->id);
                            $butuhSesi = count($santriMK[$terpilih->id][$kelas]);
                        @endphp

                        <h2>
                            {{ $terpilih->nama }} — {{ $pertemuan->tanggal->format('d/m/Y') }} · {{ $pertemuan->jamLabel() }} · Kelas {{ $kelas }}
                            <span class="dk-ket">
                                Sesi {{ $nomorSesi === false ? '—' : $nomorSesi + 1 }} dari {{ $sesiList->count() }} ·
                                tercatat {{ $sudahTercatat }} dari {{ $butuhSesi }} santri ·
                                {{ $pertemuan->materi ?: 'belum ada materi' }}
                            </span>
                        </h2>

                        {{-- HP --}}
                        <div class="dk-saja-hp">
                            @forelse($daftar as $i => $baris)
                                <div class="dk-baris-santri dk-bar-santri">
                                    <p class="dk-nama">{{ $i + 1 }}. {{ $baris->siswa->nama_lengkap }}</p>
                                    <p class="dk-meta" style="margin-top:4px"><span class="dk-pil">{{ $baris->siswa->kelas }}</span></p>
                                    <div class="dk-pilih">
                                        @foreach($statusList as $kode => $label)
                                            <label>
                                                <input type="radio" name="status[{{ $baris->siswa->id }}]" value="{{ $kode }}" @checked($baris->status === $kode)>
                                                <span>{{ $label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <label class="dk-lbl" style="margin-top:10px">
                                        <span>Keterangan (opsional)</span>
                                        <input name="keterangan[{{ $baris->siswa->id }}]" value="{{ $baris->keterangan }}" placeholder="mis. sakit demam" class="dk-kendali dk-kecil">
                                    </label>
                                </div>
                            @empty
                                <div class="dk-kosong">Tidak ada santri untuk mapel ini pada wewenang Anda.</div>
                            @endforelse
                        </div>

                        {{-- layar lebar --}}
                        <div class="dk-saja-lebar">
                            <div class="dk-tabel-bungkus">
                                <table class="dk-tabel" style="min-width:860px">
                                    <colgroup>
                                        <col style="width:56px"><col><col style="width:74px">
                                        <col style="width:200px"><col style="width:280px">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th class="dk-tengah">No</th>
                                            <th>Nama santri</th>
                                            <th>Kelas</th>
                                            <th>Status kehadiran</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($daftar as $i => $baris)
                                            <tr class="dk-bar-santri">
                                                <td class="dk-nomor">{{ $i + 1 }}</td>
                                                <td class="nama">{{ $baris->siswa->nama_lengkap }}</td>
                                                <td>{{ $baris->siswa->kelas }}</td>
                                                <td>
                                                    <select name="status[{{ $baris->siswa->id }}]" class="dk-kendali dk-kecil">
                                                        @foreach($statusList as $kode => $label)
                                                            <option value="{{ $kode }}" @selected($baris->status === $kode)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td>
                                                    <input name="keterangan[{{ $baris->siswa->id }}]" value="{{ $baris->keterangan }}" placeholder="—" class="dk-kendali dk-kecil">
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="dk-kosong">Tidak ada santri untuk mapel ini pada wewenang Anda.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="dk-bar">
                            <span id="dk-hitung" class="dk-hitung" data-kata="santri dalam daftar"></span>
                            <div class="dk-cari">
                                <button type="button" class="dk-tombol sekunder" onclick="dkSemuaHadir()">Semua hadir</button>
                                @if($sesiBerikut)
                                    <button class="dk-tombol hijau" name="lanjut" value="1">Simpan &amp; sesi berikutnya</button>
                                @endif
                                <button class="dk-tombol utama">Simpan absensi</button>
                            </div>
                        </div>

                        @if($rekap)
                            <p class="dk-bantu">
                                Tercatat pada sesi ini: {{ $rekap['hadir'] }} hadir · {{ $rekap['sakit'] }} sakit · {{ $rekap['izin'] }} izin · {{ $rekap['alpa'] }} alpa
                            </p>
                        @endif
                    </form>
                @endif

                {{-- tambah sesi manual (jarang dipakai) --}}
                @if($terpilih)
                    <div class="dk-kartu">
                        <details>
                            <summary style="cursor:pointer; font-size:12.5px; font-weight:800; color:#1f3a5f; padding:4px 0">
                                ➕ Catat sesi tambahan (di luar jadwal)
                            </summary>
                            <form method="POST" action="{{ route('diniyah.absensi.pertemuan') }}" class="dk-kisi empat" style="margin-top:10px">
                                @csrf
                                <input type="hidden" name="mapel_id" value="{{ $terpilih->id }}">
                                <label class="dk-lbl">
                                    <span>Tanggal</span>
                                    <input type="date" name="tanggal" required value="{{ now()->toDateString() }}" class="dk-kendali">
                                </label>
                                <label class="dk-lbl">
                                    <span>Jam</span>
                                    <select name="jam_ke" class="dk-kendali">
                                        @foreach(\App\Models\DiniyahJadwal::WAKTU as $kode => $waktu)
                                            <option value="{{ $kode }}">{{ $waktu }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <input type="hidden" name="kelas" value="{{ $kelas }}">
                                <label class="dk-lbl dk-span2">
                                    <span>Materi / topik kajian</span>
                                    <input name="materi" placeholder="mis. Bab Isim &amp; Fi'il — latihan i'rab" class="dk-kendali">
                                </label>
                                <div class="dk-lebar">
                                    <button class="dk-tombol sekunder">Simpan sesi tambahan &amp; isi absensinya</button>
                                </div>
                            </form>
                        </details>
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
