<?php

namespace App\Http\Controllers;

use App\Models\DiniyahJadwal;
use App\Models\DiniyahMapel;
use App\Models\DiniyahPeriode;
use App\Models\DiniyahPertemuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * JADWAL MINGGUAN KAJIAN DINIYAH (30 Nov 2026)
 * =====================================================================
 * Kepala Diniyah menetapkan slot tiap mapel: hari + jam ke. Slot inilah yang
 * menjadi acuan "pertemuan yang seharusnya ada" pada kalender semester.
 *
 * `susun()` membuat pertemuan nyata dari jadwal × kalender (melewati hari
 * libur). Aman dijalankan berulang: hanya menambah pertemuan yang belum ada,
 * tidak menghapus pertemuan yang sudah berisi absensi.
 */
class DiniyahJadwalController extends Controller
{
    public function index()
    {
        $periode = DiniyahPeriode::aktifSekarang();
        $mapel = DiniyahMapel::aktif()->with('kelas')->orderBy('urutan')->orderBy('nama')->get();

        $jadwal = DiniyahJadwal::whereIn('mapel_id', $mapel->pluck('id')->all() ?: [0])
            ->orderBy('hari')
            ->orderBy('jam_ke')
            ->get()
            ->groupBy('mapel_id');

        $efektif = $periode?->tanggalEfektif() ?? [];

        $tersusun = $periode
            ? DiniyahPertemuan::where('periode_id', $periode->id)
                ->selectRaw('mapel_id, COUNT(*) as j')
                ->groupBy('mapel_id')
                ->pluck('j', 'mapel_id')
                ->all()
            : [];

        $ringkas = $mapel->map(fn ($m) => (object) [
            'mapel'    => $m,
            'slot'     => $jadwal[$m->id] ?? collect(),
            'santri'   => count($m->santriIds()),
            'target'   => $periode ? $periode->targetPertemuan($m, $efektif) : 0,
            'tersusun' => (int) ($tersusun[$m->id] ?? 0),
        ]);

        return view('diniyah.jadwal', [
            'periode'    => $periode,
            'ringkas'    => $ringkas,
            'hariList'   => DiniyahJadwal::HARI,
            'kelasSemua' => array_values(array_unique(array_merge(...array_map(fn ($m) => $m->daftarKelas(), $mapel->all() ?: [])))),
            'totalSlot'  => array_sum($ringkas->map(fn ($r) => $r->slot->count())->all()),
            'totalTidakBerjadwal' => $ringkas->where(fn ($r) => $r->slot->isEmpty())->count(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'mapel_id' => 'required|integer|exists:diniyah_mapels,id',
            'hari'     => 'required|integer|between:1,7',
            'jam_ke'   => 'required|integer|between:1,20',
            'kelas'    => 'nullable|string|max:20',
        ], [], ['hari' => 'hari', 'jam_ke' => 'jam ke']);

        $mapel = DiniyahMapel::findOrFail($request->input('mapel_id'));

        $jadwal = DiniyahJadwal::firstOrCreate([
            'mapel_id' => $mapel->id,
            'kelas'    => $this->rapikanKelas($mapel, $request->input('kelas')),
            'hari'     => (int) $request->input('hari'),
            'jam_ke'   => (int) $request->input('jam_ke'),
        ]);

        $this->samakanJp($mapel->id);

        $pesan = $jadwal->wasRecentlyCreated
            ? 'Jadwal ' . $mapel->nama . ': ' . $jadwal->label() . ' tersimpan.'
            : 'Slot itu sudah ada di jadwal ' . $mapel->nama . '.';

        // Kalender berubah? Pertemuan baru bisa langsung disusun.
        return back()->with('success', $pesan . ' Tekan "Susun pertemuan semester" agar pertemuan nyata dibuat.');
    }

    public function destroy($id)
    {
        $jadwal = DiniyahJadwal::findOrFail($id);
        $mapelId = $jadwal->mapel_id;
        $label = $jadwal->label();
        $jadwal->delete();

        $this->samakanJp($mapelId);

        return back()->with('success', 'Slot ' . $label . ' dihapus dari jadwal. Pertemuan yang sudah terlanjur tersusun TIDAK ikut dihapus.');
    }

    /**
     * Isi jadwal BORONGAN: satu kiriman untuk banyak mapel sekaligus,
     * supaya Kepala Diniyah tidak menekan "Tambah slot" puluhan kali.
     */
    public function borongan(Request $request)
    {
        $data = $request->validate([
            'mapel_id'   => 'required|array|min:1',
            'mapel_id.*' => 'integer|exists:diniyah_mapels,id',
            'hari'       => 'nullable|array',
            'hari.*'     => 'nullable|integer|between:1,7',
            'jam_ke'     => 'nullable|array',
            'jam_ke.*'   => 'nullable|integer|between:1,20',
            'kelas'      => 'nullable|array',
            'kelas.*'    => 'nullable|string|max:20',
        ]);

        $mapelDiisi = [];
        $baru = 0;
        $sudah = 0;

        DB::transaction(function () use ($data, &$mapelDiisi, &$baru, &$sudah) {
            foreach ($data['mapel_id'] as $i => $mapelId) {
                $hari = $data['hari'][$i] ?? null;
                $jam = $data['jam_ke'][$i] ?? null;

                if (! $hari || ! $jam) {
                    continue;
                }

                $mapel = DiniyahMapel::find((int) $mapelId);

                if (! $mapel) {
                    continue;
                }

                $jadwal = DiniyahJadwal::firstOrCreate([
                    'mapel_id' => $mapel->id,
                    'kelas'    => $this->rapikanKelas($mapel, $data['kelas'][$i] ?? ''),
                    'hari'     => (int) $hari,
                    'jam_ke'   => (int) $jam,
                ]);

                $mapelDiisi[(int) $mapelId] = true;
                $jadwal->wasRecentlyCreated ? $baru++ : $sudah++;
            }
        });

        foreach (array_keys($mapelDiisi) as $mapelId) {
            $this->samakanJp($mapelId);
        }

        if ($baru === 0 && $sudah === 0) {
            return back()->with('error', 'Belum ada baris yang diisi. Pilih hari dan jam ke untuk mapel yang mau dijadwalkan.');
        }

        $pesan = 'Jadwal borongan tersimpan: ' . $baru . ' slot baru';

        if ($sudah > 0) {
            $pesan .= ', ' . $sudah . ' sudah ada sebelumnya';
        }

        return back()->with('success', $pesan . '. Tekan "Susun / perbarui pertemuan semester" agar pertemuan nyata dibuat.');
    }

    /**
     * Susun pertemuan semester dari jadwal × kalender (tanpa hari libur).
     * Pertemuan yang sudah ada (termasuk yang manual) dibiarkan apa adanya.
     */
    public function susun(Request $request)
    {
        $periodeId = (int) $request->input('periode', 0);
        $periode = $periodeId > 0 ? DiniyahPeriode::find($periodeId) : DiniyahPeriode::aktifSekarang();

        if (! $periode) {
            return back()->with('error', 'Belum ada periode diniyah — buat dulu di tab Periode.');
        }

        if (! $periode->punyaKalender()) {
            return back()->with('error', 'Isi tanggal mulai & selesai semester di tab Periode sebelum menyusun pertemuan.');
        }

        $hasil = $this->susunkan($periode);

        $pesan = 'Pertemuan semester ' . $periode->label() . ' disusun: ' . $hasil['dibuat'] . ' pertemuan baru';

        if ($hasil['sudah'] > 0) {
            $pesan .= ', ' . $hasil['sudah'] . ' sudah ada sebelumnya';
        }

        $pesan .= '.';

        if ($hasil['tanpa_jadwal'] > 0) {
            $pesan .= ' ' . $hasil['tanpa_jadwal'] . ' mapel belum punya jadwal, jadi belum disusun.';
        }

        return redirect()->route('diniyah.jadwal')->with('success', $pesan);
    }

    /**
     * Inti penyusunan: pertemuan nyata dari jadwal × kalender.
     * Dipisah dari HTTP supaya bisa diuji dengan data nyata tanpa sesi.
     *
     * @return array{dibuat:int, sudah:int, tanpa_jadwal:int}
     */
    public function susunkan(DiniyahPeriode $periode): array
    {
        $efektif = $periode->tanggalEfektif();
        $mapel = DiniyahMapel::aktif()->get();

        $dibuat = 0;
        $sudah = 0;
        $tanpaJadwal = 0;

        DB::transaction(function () use ($periode, $efektif, $mapel, &$dibuat, &$sudah, &$tanpaJadwal) {
            foreach ($mapel as $m) {
                $slot = DiniyahJadwal::where('mapel_id', $m->id)->get();

                if ($slot->isEmpty()) {
                    $tanpaJadwal++;

                    continue;
                }

                foreach ($slot as $s) {
                    foreach ($efektif as $tanggal) {
                        if ((int) date('N', strtotime($tanggal)) !== (int) $s->hari) {
                            continue;
                        }

                        // Cari dengan whereDate: kolom `tanggal` bertipe DATE, dan
                        // perbandingan teks biasa bisa meleset (MySQL vs SQLite).
                        $pertemuan = DiniyahPertemuan::where('mapel_id', $m->id)
                            ->where('kelas', (string) $s->kelas)
                            ->whereDate('tanggal', $tanggal)
                            ->where('jam_ke', $s->jam_ke)
                            ->first();

                        if ($pertemuan) {
                            $sudah++;

                            continue;
                        }

                        DiniyahPertemuan::create([
                            'periode_id'    => $periode->id,
                            'mapel_id'      => $m->id,
                            'kelas'         => (string) $s->kelas,
                            'jadwal_id'     => $s->id,
                            'tanggal'       => $tanggal,
                            'jam_ke'        => $s->jam_ke,
                            'guru_pengampu' => $m->guruTampil(),
                            'dicatat_oleh'  => auth()->id(),
                        ]);

                        $dibuat++;
                    }
                }
            }
        });

        return [
            'dibuat'       => $dibuat,
            'sudah'        => $sudah,
            'tanpa_jadwal' => $tanpaJadwal,
        ];
    }

    /** JP/pekan mengikuti jumlah slot (dipakai bila jadwal belum diisi). */
    private function samakanJp(int $mapelId): void
    {
        $jumlah = DiniyahJadwal::where('mapel_id', $mapelId)->count();

        if ($jumlah > 0) {
            DiniyahMapel::where('id', $mapelId)->update(['jp_pekan' => min($jumlah, 20)]);
        }
    }

    /** Kelas slot harus termasuk kelas mapel; selain itu dianggap "semua kelas". */
    private function rapikanKelas(DiniyahMapel $mapel, $kelas): string
    {
        $kelas = trim((string) $kelas);

        return in_array($kelas, $mapel->daftarKelas(), true) ? $kelas : '';
    }
}
