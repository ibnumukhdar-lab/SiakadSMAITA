<x-app-layout>
    @include('diniyah._gaya')
    <style>
        .dk-ttd {
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 18px 16px 14px;
            max-width: 300px;
            margin: 0 auto;
            text-align: center;
            background: #f8fafc;
        }
        .dk-ttd .peran { font-family: 'Amiri', serif; font-size: 16px; margin: 0; color: #1e293b; }
        .dk-ttd .peran-id { font-size: 9.5px; font-weight: 700; letter-spacing: .3px; color: #94a3b8; margin: 2px 0 0; text-transform: uppercase; }
        .dk-ttd .ruang { height: 54px; }
        .dk-ttd .nama { font-weight: 800; font-size: 13px; border-top: 1px solid #94a3b8; padding-top: 4px; margin: 0; }
        .dk-ttd .nama.arab { font-family: 'Amiri', serif; font-size: 19px; }
        .dk-ttd .gelar { font-family: 'Amiri', serif; font-size: 13.5px; font-weight: 600; color: #475569; margin: 3px 0 0; }
        .dk-ttd .nipa { font-size: 9.5px; font-weight: 600; color: #94a3b8; margin: 6px 0 0; }
        .dk-contoh { font-family: 'Amiri', serif; font-size: 15px; color: #475569; }
    </style>

    <div class="dk-wrap">
        <div class="dk-tumpuk">
            @include('diniyah._kepala', [
                'judul' => $judul,
                'keterangan' => $keterangan,
                'tab' => $tab,
            ])

            <div class="dk-kartu">
                <h2>Nama Arab penanda tangan
                    <span class="dk-ket">Dipakai HANYA di blok tanda tangan rapor diniyah. Nama resmi akun di SIAKAD tidak berubah.</span>
                </h2>

                <form method="POST" action="{{ route('diniyah.tanda-tangan.simpan') }}">
                    @csrf
                    <div class="dk-kisi dua">
                        <label class="dk-lbl">
                            <span>Nama Arab</span>
                            <input name="nama_arab" dir="rtl" value="{{ old('nama_arab', $pengaturan->kepala_diniyah_nama_arab) }}"
                                   placeholder="محمد عطاء النعم" class="dk-kendali dk-arab">
                        </label>

                        <label class="dk-lbl">
                            <span>Gelar Arab — ditulis setelah koma, di samping nama (boleh kosong)</span>
                            <input name="gelar_arab" dir="rtl" value="{{ old('gelar_arab', $pengaturan->kepala_diniyah_gelar_arab) }}"
                                   placeholder="الماجستير" class="dk-kendali dk-arab">
                        </label>
                    </div>

                    <div class="dk-bar" style="margin-top: 14px">
                        <button class="dk-tombol utama">Simpan nama Arab</button>
                        <span class="dk-bantu" style="margin: 0">
                            Huruf Latin ditolak. Kosongkan kedua kotak untuk kembali mencetak nama akun
                            (<strong>{{ $namaLatin ?: 'belum ada pemegang peran Kepala Diniyah' }}</strong>{{ $nipa ? ' · NIPA ' . $nipa : '' }}).
                        </span>
                    </div>
                </form>
            </div>

            <div class="dk-kartu">
                <h2>Pratinjau blok tanda tangan
                    <span class="dk-ket">Persis seperti yang tercetak di rapor diniyah (bahasa Arab).</span>
                </h2>

                <div class="dk-ttd">
                    <p class="peran">رئيس الكُلِّيَّة الدِّينِيَّة</p>
                    <p class="peran-id">Kepala Kulliyyat Diiniyyah</p>
                    <div class="ruang"></div>
                    @php
                        $pratinjauNama = trim((string) $pengaturan->kepala_diniyah_nama_arab);
                        $pratinjauGelar = trim((string) $pengaturan->kepala_diniyah_gelar_arab);
                    @endphp
                    @if($pratinjauNama !== '')
                        <p class="nama arab">{{ $pratinjauNama . ($pratinjauGelar !== '' ? '، ' . $pratinjauGelar : '') }}</p>
                    @else
                        <p class="nama">{{ $namaLatin ?: '...............................' }}</p>
                    @endif
                    @if(! empty($nipa))
                        <p class="nipa">NIPA: {{ $nipa }}</p>
                    @endif
                </div>

                <p class="dk-bantu" style="text-align: center; margin-top: 12px">
                    Contoh penulisan: <span class="dk-contoh">محمد عطاء النعم، الماجستير</span> — nama di kotak pertama,
                    <span class="dk-contoh">الماجستير</span> di kotak gelar.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
