<x-app-layout>
    @include('diniyah._gaya')
    <div class="dk-wrap">
        <div class="dk-tumpuk">
            @include('diniyah._kepala', [
                'judul' => 'Pembinaan Khusus',
                'keterangan' => 'Isi bila santri ini memang mendapat jam pembinaan. Judul boleh dikosongkan — keterangannya saja yang tercetak.',
                'tab' => 'pembinaan',
            ])

            <div class="dk-kartu">
                <p style="margin:0 0 2px; font-size:16px; font-weight:800; color:#1e293b">{{ $santri->nama_lengkap }}</p>
                <p class="dk-meta" style="margin:0 0 4px">
                    Kelas {{ $santri->kelas }}
                    @if($santri->nisn) · NISN {{ $santri->nisn }} @endif
                    · {{ $periode->label() }}
                </p>
                <p class="dk-bantu" style="margin-top:6px">
                    Rapor mencetak bagian ini hanya bila ada isinya. Mengosongkan judul <em>dan</em> keterangan pada satu baris akan menghapus baris itu.
                </p>
            </div>

            <form method="POST" action="{{ route('diniyah.pembinaan.simpan', ['siswa' => $santri->id]) }}">
                @csrf
                <input type="hidden" name="periode" value="{{ $periode->id }}">

                @for($i = 0; $i < $maksBaris; $i++)
                    @php $b = $baris[$i] ?? null; @endphp
                    <div class="dk-kartu">
                        <div class="dk-kisi dua">
                            <label class="dk-lbl dk-lebar">
                                <span>Judul pembinaan {{ $i + 1 }} (opsional)</span>
                                <input name="judul[{{ $i }}]"
                                       value="{{ old('judul.' . $i, $b->judul ?? '') }}"
                                       maxlength="120" dir="auto"
                                       placeholder="mis. تحسين القراءة / Tahsin bacaan"
                                       class="dk-kendali">
                            </label>

                            <label class="dk-lbl dk-lebar">
                                <span>Keterangan {{ $i + 1 }} (opsional)</span>
                                <input name="keterangan[{{ $i }}]"
                                       value="{{ old('keterangan.' . $i, $b->keterangan ?? '') }}"
                                       maxlength="500" dir="auto"
                                       placeholder="mis. dua pertemuan pekan, fokus makhraj huruf"
                                       class="dk-kendali">
                            </label>
                        </div>
                    </div>
                @endfor

                @if($errors->any())
                    <div class="dk-pesan galat">{{ $errors->first() }}</div>
                @endif

                <div class="dk-kartu">
                    <div class="dk-bar">
                        <button class="dk-tombol utama">Simpan pembinaan</button>
                        <a class="dk-tombol sekunder" href="{{ route('diniyah.pembinaan', ['periode' => $periode->id]) }}">Kembali</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
