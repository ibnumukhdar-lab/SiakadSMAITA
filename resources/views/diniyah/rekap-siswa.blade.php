<x-app-layout>
    @include('diniyah._gaya')
    <div class="dk-wrap">
        <div class="dk-tumpuk">
            @include('diniyah._kepala', [
                'judul' => 'Rekap Absensi — ' . $santri->nama_lengkap,
                'keterangan' => 'Seluruh pertemuan pada periode ini. Status yang salah bisa langsung diubah di sini, lalu tekan Simpan perubahan.',
                'tab' => 'rekap',
            ])

            {{-- Ringkasan santri --}}
            <div class="dk-kartu">
                <div class="dk-angka-baris">
                    <div class="dk-angka hijau">
                        <b>{{ $hitung['hadir'] }}</b>
                        <span>Hadir</span>
                    </div>
                    <div class="dk-angka">
                        <b>{{ $hitung['sakit'] }}</b>
                        <span>Sakit</span>
                    </div>
                    <div class="dk-angka">
                        <b>{{ $hitung['izin'] }}</b>
                        <span>Izin</span>
                    </div>
                    <div class="dk-angka">
                        <b>{{ $hitung['alpa'] }}</b>
                        <span>Alpa</span>
                    </div>
                </div>
                <p class="dk-bantu">
                    Kelas {{ $santri->kelas }} · tercatat <strong>{{ $tercatat }}</strong> dari <strong>{{ $harus }}</strong> pertemuan berjalan
                    · belum diisi <strong>{{ $belum }}</strong>
                    · kehadiran dari yang tercatat <strong>{{ $persen === null ? '—' : $persen . '%' }}</strong>
                    @if($targetSemester > 0)
                        · seharusnya <strong>{{ $targetSemester }}</strong> pertemuan pada semester ini
                    @endif
                </p>
                <div class="dk-cari" style="margin-top:10px">
                    <a href="{{ route('diniyah.absensi.rekap', $terpilih ? ['periode' => $periode?->id, 'mapel' => $terpilih->id] : ['periode' => $periode?->id]) }}" class="dk-tombol sekunder">← Kembali ke rekap semester</a>
                </div>
            </div>

            {{-- Saringan rincian --}}
            <div class="dk-kartu">
                <form method="GET" action="{{ route('diniyah.absensi.rekap.siswa', $santri->id) }}" class="dk-kisi empat">
                    <label class="dk-lbl">
                        <span>Periode / semester</span>
                        <select name="periode" onchange="this.form.submit()" class="dk-kendali">
                            @forelse($periodes as $p)
                                <option value="{{ $p->id }}" @selected($periode && $periode->id === $p->id)>{{ $p->label() }}</option>
                            @empty
                                <option value="">— belum ada periode —</option>
                            @endforelse
                        </select>
                    </label>
                    <label class="dk-lbl">
                        <span>Mata pelajaran</span>
                        <select name="mapel" onchange="this.form.submit()" class="dk-kendali">
                            <option value="0" @selected(! $terpilih)>— semua mata pelajaran —</option>
                            @foreach($mapelList as $m)
                                <option value="{{ $m->id }}" @selected($terpilih && $terpilih->id === $m->id)>{{ $m->nama }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="dk-lbl">
                        <span>Penyaringan</span>
                        <span class="dk-cip" style="width:100%">
                            <input type="checkbox" name="kosong" value="1" onchange="this.form.submit()" @checked($hanyaKosong)>
                            Hanya yang belum diisi
                        </span>
                    </label>
                    <div class="dk-lebar dk-cari">
                        <button class="dk-tombol utama">Saring</button>
                    </div>
                </form>
            </div>

            {{-- Rincian per pertemuan (bisa dikoreksi) --}}
            <form method="POST" action="{{ route('diniyah.absensi.rekap.simpan', $santri->id) }}" class="dk-kartu">
                @csrf
                <h2>
                    Rincian per pertemuan
                    <span class="dk-ket">Pilih "— belum diisi —" untuk menghapus catatan yang salah. Materi pertemuan tidak bisa diubah dari sini.</span>
                </h2>

                @if($baris->isEmpty())
                    <div class="dk-kosong">
                        <span class="dk-ikon">📅</span>
                        Belum ada pertemuan pada saringan ini.<br>
                        Pertemuan dicatat dari halaman <a href="{{ route('diniyah.absensi') }}" style="color:#1f3a5f; font-weight:800">Absensi</a>.
                    </div>
                @else
                    {{-- HP --}}
                    <div class="dk-saja-hp">
                        @foreach($baris as $i => $b)
                            <div class="dk-baris-santri">
                                <p class="dk-nama">{{ $b->pertemuan->tanggal->format('d/m/Y') }}@if($b->pertemuan->jam_ke) · {{ $b->pertemuan->jamLabel() }} @endif</p>
                                <p class="dk-meta" style="margin-top:4px">
                                    <span class="dk-pil">{{ $b->pertemuan->mapel->nama }}</span>
                                    @if($b->status === '')
                                        &nbsp;<span class="dk-cip-status st-kosong">belum diisi</span>
                                    @endif
                                </p>
                                <p class="dk-bantu" style="margin-top:4px">{{ $b->pertemuan->materi ?: 'belum ada materi' }}</p>
                                <label class="dk-lbl" style="margin-top:10px">
                                    <span>Status kehadiran</span>
                                    <select name="status[{{ $b->pertemuan->id }}]" class="dk-kendali">
                                        <option value="" @selected($b->status === '')>— belum diisi —</option>
                                        @foreach($statusList as $kode => $label)
                                            <option value="{{ $kode }}" @selected($b->status === $kode)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="dk-lbl" style="margin-top:10px">
                                    <span>Keterangan (opsional)</span>
                                    <input name="keterangan[{{ $b->pertemuan->id }}]" value="{{ $b->keterangan }}" placeholder="mis. sakit demam" class="dk-kendali dk-kecil">
                                </label>
                            </div>
                        @endforeach
                    </div>

                    {{-- layar lebar --}}
                    <div class="dk-saja-lebar">
                        <div class="dk-tabel-bungkus">
                            <table class="dk-tabel" style="min-width:860px">
                                <colgroup>
                                    <col style="width:52px"><col style="width:104px"><col>
                                    <col style="width:66px"><col style="width:170px"><col style="width:220px">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="dk-tengah">No</th>
                                        <th>Tanggal</th>
                                        <th>Mata pelajaran / materi</th>
                                        <th class="dk-tengah">Jam</th>
                                        <th>Status kehadiran</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($baris as $i => $b)
                                        <tr>
                                            <td class="dk-nomor">{{ $i + 1 }}</td>
                                            <td>{{ $b->pertemuan->tanggal->format('d/m/Y') }}</td>
                                            <td class="nama">
                                                {{ $b->pertemuan->mapel->nama }}
                                                <span style="display:block; font-size:11.5px; font-weight:600; color:#64748b">{{ $b->pertemuan->materi ?: 'belum ada materi' }}</span>
                                            </td>
                                            <td class="dk-tengah">{{ \App\Models\DiniyahJadwal::labelJam($b->pertemuan->jam_ke) }}</td>
                                            <td>
                                                <select name="status[{{ $b->pertemuan->id }}]" class="dk-kendali dk-kecil">
                                                    <option value="" @selected($b->status === '')>— belum diisi —</option>
                                                    @foreach($statusList as $kode => $label)
                                                        <option value="{{ $kode }}" @selected($b->status === $kode)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <input name="keterangan[{{ $b->pertemuan->id }}]" value="{{ $b->keterangan }}" placeholder="—" class="dk-kendali dk-kecil">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="dk-bar">
                        <span class="dk-hitung">{{ count($baris) }} baris ditampilkan</span>
                        <div class="dk-cari">
                            <button class="dk-tombol utama">Simpan perubahan</button>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </div>
</x-app-layout>
