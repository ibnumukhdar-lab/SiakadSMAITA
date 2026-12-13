<x-app-layout>
    @include('diniyah._gaya')
    <div class="dk-wrap">
        <div class="dk-tumpuk">
            @include('diniyah._kepala', [
                'judul' => 'Pembinaan Khusus',
                'keterangan' => 'Jam pembinaan perbaikan bacaan Al-Qur\'an untuk santri tertentu (mis. تحسين القراءة). Tidak semua santri punya — yang kosong tidak dicetak di rapor.',
                'tab' => 'pembinaan',
            ])

            <div class="dk-kartu">
                <form method="GET" action="{{ route('diniyah.pembinaan') }}" class="dk-kisi dua">
                    <label class="dk-lbl">
                        <span>Periode</span>
                        <select name="periode" onchange="this.form.submit()" class="dk-kendali">
                            @foreach($periodeList as $p)
                                <option value="{{ $p->id }}" @selected($periode->id === $p->id)>{{ $p->label() }}{{ $p->terbuka ? ' (terbuka)' : '' }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="dk-lbl">
                        <span>Kelas</span>
                        <select name="kelas" onchange="this.form.submit()" class="dk-kendali">
                            <option value="">Semua kelas</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k }}" @selected($kelas === $k)>{{ $k }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="dk-lbl dk-lebar">
                        <span>Cari santri</span>
                        <input name="q" value="{{ $q }}" placeholder="Nama atau NISN" class="dk-kendali">
                    </label>

                    <div class="dk-lebar dk-bar">
                        <button class="dk-tombol utama">Cari</button>
                        <span class="dk-bantu" style="margin:0">
                            {{ $santri->count() }} santri · maksimal {{ $maksBaris }} baris pembinaan per santri
                            @if(! $bolehIsi) · Anda hanya dapat melihat @endif
                        </span>
                    </div>
                </form>
            </div>

            <div class="dk-kartu">
                @forelse($santri as $s)
                    @php $jumlah = (int) ($terisi[$s->id] ?? 0); @endphp
                    <div class="dk-item">
                        <div style="min-width:0">
                            <p style="margin:0; font-size:14px; font-weight:800; color:#1e293b">{{ $s->nama_lengkap }}</p>
                            <p class="dk-meta" style="margin:3px 0 0">
                                Kelas {{ $s->kelas }}
                                @if($s->nisn) · NISN {{ $s->nisn }} @endif
                                @if($s->nama_arab) · <span class="dk-arab">{{ $s->nama_arab }}</span> @endif
                            </p>
                        </div>

                        <div style="display:flex; align-items:center; gap:8px">
                            @if($jumlah > 0)
                                <span class="dk-cip-status" style="border-color:#bbf7d0; background:#dcfce7; color:#166534">{{ $jumlah }} pembinaan</span>
                            @else
                                <span class="dk-cip-status" style="border-color:#e2e8f0; background:#f8fafc; color:#64748b">belum ada</span>
                            @endif

                            @if($bolehIsi)
                                <a class="dk-tombol {{ $jumlah > 0 ? 'sekunder' : 'utama' }}"
                                   href="{{ route('diniyah.pembinaan.siswa', ['siswa' => $s->id, 'periode' => $periode->id]) }}">
                                    {{ $jumlah > 0 ? 'Ubah' : 'Isi' }}
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="dk-kosong">
                        <span class="dk-ikon">🕌</span>
                        Tidak ada santri yang cocok dengan pencarian ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
