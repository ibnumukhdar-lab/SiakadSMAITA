<x-app-layout>
    @include('diniyah._gaya')
    <div class="dk-wrap">
        <div class="dk-tumpuk">
            @include('diniyah._kepala', [
                'judul' => 'Rekap Absensi Diniyah',
                'keterangan' => 'Seluruh pertemuan dalam satu semester sekaligus: ringkasan, pertemuan yang belum lengkap, dan rekap per santri yang bisa dirinci serta dikoreksi.',
                'tab' => 'rekap',
            ])

            {{-- Saringan --}}
            <div class="dk-kartu">
                <form method="GET" action="{{ route('diniyah.absensi.rekap') }}" class="dk-kisi empat">
                    <label class="dk-lbl">
                        <span>Periode / semester</span>
                        <select name="periode" onchange="this.form.submit()" class="dk-kendali">
                            @forelse($periodes as $p)
                                <option value="{{ $p->id }}" @selected($periode && $periode->id === $p->id)>{{ $p->label() }}{{ $p->terbuka ? ' (terbuka)' : '' }}</option>
                            @empty
                                <option value="">— belum ada periode —</option>
                            @endforelse
                        </select>
                    </label>
                    <label class="dk-lbl">
                        <span>Mata pelajaran</span>
                        <select name="mapel" onchange="this.form.submit()" class="dk-kendali">
                            <option value="0">— semua mata pelajaran —</option>
                            @foreach($mapelList as $m)
                                <option value="{{ $m->id }}" @selected($terpilih && $terpilih->id === $m->id)>{{ $m->nama }} ({{ implode(', ', $m->daftarKelas()) }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="dk-lbl">
                        <span>Kelas</span>
                        <select name="kelas" onchange="this.form.submit()" class="dk-kendali">
                            <option value="">— semua kelas —</option>
                            @foreach($kelasOpsi as $k)
                                <option value="{{ $k }}" @selected($kelas === $k)>{{ $k }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="dk-lbl">
                        <span>Cari nama santri</span>
                        <input name="q" value="{{ $cari }}" placeholder="ketik nama" class="dk-kendali">
                    </label>
                    <div class="dk-lebar dk-cari">
                        <button class="dk-tombol utama">Saring</button>
                        <a href="{{ route('diniyah.absensi.rekap', ['periode' => $periode?->id]) }}" class="dk-tombol sekunder">Bersihkan saringan</a>
                        <a href="{{ route('diniyah.absensi.rekap.ekspor', request()->query()) }}" class="dk-tombol sekunder">⬇️ Ekspor CSV</a>
                    </div>
                </form>
                @if($periode && ! $periode->terbuka)
                    <p class="dk-bantu"><strong style="color:#b45309">Periode ini sudah ditutup.</strong> Data tetap bisa dilihat; perbaikan sebaiknya dikoordinasikan dengan Kepala Diniyah.</p>
                @endif
            </div>

            {{-- Ringkasan --}}
            <div class="dk-kartu">
                <h2>
                    Ringkasan semester
                    <span class="dk-ket">{{ $periode ? $periode->label() : 'semua periode' }} · {{ $terpilih ? $terpilih->nama : 'semua mata pelajaran' }}</span>
                </h2>
                <div class="dk-angka-baris">
                    <div class="dk-angka">
                        <b>{{ $ringkasan['pertemuan'] }}</b>
                        <span>Pertemuan tercatat</span>
                    </div>
                    <div class="dk-angka {{ $ringkasan['kurang'] > 0 ? 'ingat' : 'hijau' }}">
                        <b>{{ $ringkasan['kurang'] }}</b>
                        <span>Belum lengkap</span>
                    </div>
                    <div class="dk-angka">
                        <b>{{ $ringkasan['santri'] }}</b>
                        <span>Santri</span>
                    </div>
                    <div class="dk-angka {{ $ringkasan['selKosong'] > 0 ? 'ingat' : 'hijau' }}">
                        <b>{{ $ringkasan['selKosong'] }}</b>
                        <span>Sel belum diisi</span>
                    </div>
                </div>
                <p class="dk-bantu">
                    Rata-rata kehadiran dari absensi yang sudah tercatat:
                    <strong>{{ $ringkasan['rataHadir'] === null ? '—' : $ringkasan['rataHadir'] . '%' }}</strong>.
                    Pertemuan yang belum diisi dihitung sebagai <em>belum diisi</em>, bukan alpa — rapor tidak dihukum oleh kesalahan administrasi.
                </p>
                @if($ringkasan['target'] > 0)
                    <p class="dk-bantu">
                        Seharusnya ada <strong>{{ $ringkasan['target'] }}</strong> pertemuan pada semester ini (jadwal × kalender, tanpa hari libur);
                        tersusun <strong>{{ $ringkasan['pertemuan'] }}</strong>.
                        @if($ringkasan['belumTersusun'] > 0)
                            <strong style="color:#b45309">{{ $ringkasan['belumTersusun'] }} belum tersusun.</strong>
                        @endif
                        @if(auth()->user()->can('kelola-mapel-diniyah'))
                            <a href="{{ route('diniyah.jadwal') }}" style="color:#1f3a5f; font-weight:800">Buka jadwal &amp; susun pertemuan →</a>
                        @endif
                    </p>
                @else
                    <p class="dk-bantu">
                        <strong style="color:#b45309">Target pertemuan belum bisa dihitung</strong> — kalender semester dan/atau jadwal mingguan belum diisi.
                        @if(auth()->user()->can('kelola-mapel-diniyah'))
                            <a href="{{ route('diniyah.jadwal') }}" style="color:#1f3a5f; font-weight:800">Isi jadwal →</a>
                        @endif
                        @if(auth()->user()->can('kelola-periode-diniyah'))
                            <a href="{{ route('diniyah.periode') }}" style="color:#1f3a5f; font-weight:800">Isi kalender →</a>
                        @endif
                    </p>
                @endif
                <p class="dk-bantu">
                    Kehadiran terhadap pertemuan yang sudah berjalan:
                    <strong>{{ $ringkasan['rataTerjadwal'] === null ? '—' : $ringkasan['rataTerjadwal'] . '%' }}</strong>
                    (hadir dibagi seluruh pertemuan yang tanggalnya sudah lewat).
                </p>
            </div>

            {{-- Panduan pengisian (halaman ini untuk memeriksa, bukan mengisi dari nol) --}}
            @if(auth()->user()->can('absensi-diniyah'))
                <div class="dk-kartu">
                    <h2>
                        Cara melengkapi absensi yang belum ada
                        <span class="dk-ket">Tercepat: tandai semua hadir per mapel &amp; kelas, lalu perbaiki yang tidak hadir di halaman ini.</span>
                    </h2>
                    <p class="dk-bantu" style="margin:0 0 10px">
                        1) Buka <strong>Isi Absensi</strong> → pilih mapel &amp; kelas → tekan "Isi cepat: semua hadir".
                        2) Kembali ke halaman ini → klik nama santri → ubah sesi yang seharusnya sakit/izin/alpa.
                        3) Sesi mendatang tidak perlu diisi sekarang.
                    </p>
                    <a href="{{ route('diniyah.absensi') }}" class="dk-tombol utama">Buka Isi Absensi</a>
                </div>
            @endif

            {{-- Pertemuan belum lengkap --}}
            <div class="dk-kartu">
                <h2>
                    Pertemuan yang belum lengkap
                    <span class="dk-ket">Absensi yang terlewat bisa dilengkapi dari sini. Hanya pertemuan yang tanggalnya sudah lewat yang ditampilkan; "Isi cepat" muncul bila pertemuan itu belum punya catatan sama sekali.</span>
                </h2>

                @if($kurang->isEmpty())
                    <div class="dk-kosong">
                        <span class="dk-ikon">✅</span>
                        Semua pertemuan pada saringan ini sudah lengkap.
                    </div>
                @else
                    {{-- HP --}}
                    <div class="dk-saja-hp">
                        @foreach($kurang->take(60) as $p)
                            <div class="dk-baris-santri">
                                <p class="dk-nama">{{ $p->mapel->nama }}</p>
                                <p class="dk-meta" style="margin-top:4px">
                                    {{ $p->tanggal->format('d/m/Y') }}
                                    @if($p->jam_ke) · {{ \App\Models\DiniyahJadwal::labelJam($p->jam_ke) }} @endif
                                    · tercatat {{ $p->tercatat }} dari {{ $p->harus }}
                                </p>
                                <p class="dk-bantu" style="margin-top:4px">{{ $p->materi ?: 'belum ada materi' }}</p>
                                <div class="dk-cari" style="margin-top:10px">
                                    <a href="{{ route('diniyah.absensi', ['mapel' => $p->mapel->id, 'pertemuan' => $p->id]) }}" class="dk-tombol sekunder">Lengkapi</a>
                                    @if($p->tercatat === 0)
                                        <form method="POST" action="{{ route('diniyah.absensi.lengkapi') }}">
                                            @csrf
                                            <input type="hidden" name="pertemuan_id" value="{{ $p->id }}">
                                            <input type="hidden" name="status" value="hadir">
                                            <button class="dk-tombol hijau">Isi cepat: semua hadir</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- layar lebar --}}
                    <div class="dk-saja-lebar">
                        <div class="dk-tabel-bungkus">
                            <table class="dk-tabel" style="min-width:820px">
                                <colgroup>
                                    <col style="width:100px"><col><col style="width:70px">
                                    <col style="width:150px"><col style="width:130px"><col style="width:210px">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Mata pelajaran / materi</th>
                                        <th class="dk-tengah">Jam</th>
                                        <th class="dk-tengah">Tercatat</th>
                                        <th class="dk-tengah">Belum diisi</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($kurang->take(60) as $p)
                                        <tr>
                                            <td>{{ $p->tanggal->format('d/m/Y') }}</td>
                                            <td class="nama">
                                                {{ $p->mapel->nama }}
                                                <span style="display:block; font-size:11.5px; font-weight:600; color:#64748b">{{ $p->materi ?: 'belum ada materi' }}</span>
                                            </td>
                                            <td class="dk-tengah">{{ \App\Models\DiniyahJadwal::labelJam($p->jam_ke) }}</td>
                                            <td class="dk-tengah">{{ $p->tercatat }} / {{ $p->harus }}</td>
                                            <td class="dk-tengah">
                                                <span class="dk-cip-status st-kosong">{{ max(0, $p->harus - $p->tercatat) }} sel</span>
                                            </td>
                                            <td>
                                                <div class="dk-cari">
                                                    <a href="{{ route('diniyah.absensi', ['mapel' => $p->mapel->id, 'pertemuan' => $p->id]) }}" class="dk-tombol sekunder">Lengkapi</a>
                                                    @if($p->tercatat === 0)
                                                        <form method="POST" action="{{ route('diniyah.absensi.lengkapi') }}">
                                                            @csrf
                                                            <input type="hidden" name="pertemuan_id" value="{{ $p->id }}">
                                                            <input type="hidden" name="status" value="hadir">
                                                            <button class="dk-tombol hijau">Isi cepat</button>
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
                    @if($kurang->count() > 60)
                        <p class="dk-bantu">Menampilkan 60 pertemuan terbaru dari {{ $kurang->count() }} yang belum lengkap. Saring per mata pelajaran untuk melihat sisanya.</p>
                    @endif
                @endif
            </div>

            {{-- Rekap per santri --}}
            <div class="dk-kartu">
                <h2>
                    Rekap per santri
                    <span class="dk-ket">Klik nama santri untuk melihat rincian per pertemuan dan mengoreksi status yang salah.</span>
                </h2>

                @if($santriRingkas->isEmpty())
                    <div class="dk-kosong">
                        <span class="dk-ikon">👤</span>
                        Tidak ada santri pada saringan ini.<br>
                        Periksa kelas mata pelajaran atau kamar binaan Anda.
                    </div>
                @else
                    {{-- HP --}}
                    <div class="dk-saja-hp">
                        @foreach($santriRingkas as $i => $b)
                            <div class="dk-baris-santri">
                                <p class="dk-nama">{{ $i + 1 }}. {{ $b->siswa->nama_lengkap }}</p>
                                <p class="dk-meta" style="margin-top:4px">
                                    <span class="dk-pil">{{ $b->siswa->kelas }}</span>
                                    &nbsp; Hadir {{ $b->hadir }} · Sakit {{ $b->sakit }} · Izin {{ $b->izin }} · Alpa {{ $b->alpa }}
                                </p>
                                <p class="dk-meta" style="margin-top:4px">
                                    Belum diisi {{ $b->belum }} dari {{ $b->harus }} pertemuan berjalan
                                    @if($b->target > 0) · seharusnya {{ $b->target }} pertemuan semester ini @endif
                                    @if($b->persen !== null) · kehadiran {{ $b->persen }}% @endif
                                </p>
                                <div class="dk-cari" style="margin-top:10px">
                                    <a href="{{ route('diniyah.absensi.rekap.siswa', ['id' => $b->siswa->id] + $saringan) }}" class="dk-tombol sekunder">Rincian &amp; koreksi</a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- layar lebar --}}
                    <div class="dk-saja-lebar">
                        <div class="dk-tabel-bungkus">
                            <table class="dk-tabel" style="min-width:880px">
                                <colgroup>
                                    <col style="width:52px"><col><col style="width:70px">
                                    <col style="width:70px"><col style="width:70px"><col style="width:70px"><col style="width:70px">
                                    <col style="width:90px"><col style="width:110px"><col style="width:90px">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="dk-tengah">No</th>
                                        <th>Nama santri</th>
                                        <th class="dk-tengah">Kelas</th>
                                        <th class="dk-tengah">Hadir</th>
                                        <th class="dk-tengah">Sakit</th>
                                        <th class="dk-tengah">Izin</th>
                                        <th class="dk-tengah">Alpa</th>
                                        <th class="dk-tengah">Terjadwal</th>
                                        <th class="dk-tengah">Belum diisi</th>
                                        <th class="dk-tengah">% Hadir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($santriRingkas as $i => $b)
                                        <tr>
                                            <td class="dk-nomor">{{ $i + 1 }}</td>
                                            <td class="nama">
                                                <a href="{{ route('diniyah.absensi.rekap.siswa', ['id' => $b->siswa->id] + $saringan) }}" class="dk-tautan-nama">{{ $b->siswa->nama_lengkap }}</a>
                                            </td>
                                            <td class="dk-tengah">{{ $b->siswa->kelas }}</td>
                                            <td class="dk-tengah">{{ $b->hadir }}</td>
                                            <td class="dk-tengah">{{ $b->sakit }}</td>
                                            <td class="dk-tengah">{{ $b->izin }}</td>
                                            <td class="dk-tengah">{{ $b->alpa }}</td>
                                            <td class="dk-tengah">{{ $b->target > 0 ? $b->target : '—' }}</td>
                                            <td class="dk-tengah">
                                                @if($b->belum > 0)
                                                    <span class="dk-cip-status st-kosong">{{ $b->belum }} dari {{ $b->harus }}</span>
                                                @else
                                                    <span class="dk-cip-status st-hadir">lengkap</span>
                                                @endif
                                            </td>
                                            <td class="dk-tengah dk-persen">
                                                {{ $b->persen === null ? '—' : $b->persen . '%' }}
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
