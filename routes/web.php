<?php


use App\Http\Controllers\BeeEvaluasiController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ArsipSuratController;
use App\Http\Controllers\DashboardController; 
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\TahunAjaranController;
use App\Http\Controllers\KenaikanKelasController;
use App\Http\Controllers\PenilaianIsiController;
use App\Http\Controllers\PenilaianIsiRaporController;
use App\Http\Controllers\PenilaianSesiRaporController;
use App\Http\Controllers\PenilaianMasterController;
use App\Http\Controllers\PenilaianRekapController;
use App\Http\Controllers\PenilaianKelengkapanController;
use App\Http\Controllers\PenilaianRaporController;
use App\Http\Controllers\ProjectSrController;
use Illuminate\Support\Facades\DB;        // <-- Ditambahkan untuk Route Sinkronisasi
use Illuminate\Support\Facades\Schema;  // <-- Ditambahkan untuk Route Sinkronisasi

Route::get('/', function () {
    // Pengguna yang SUDAH login tidak perlu melihat halaman sampul: langsung ke dashboard.
    // (Breeze: /login -> '/' bila sudah login, jadi tanpa ini pengguna merasa "balik ke halaman login".)
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
});

// --- RUTE TV DISPLAY (AKSES PUBLIK / TANPA LOGIN) ---
Route::get('student-root/tv-display', [App\Http\Controllers\SrDisplaySettingController::class, 'showTv'])->name('sr.display.tv');

// --- RUTE BUKU SAKU DIGITAL BEE SMART & KLAIM POIN (AKSES PUBLIK SISWA) ---
Route::get('/buku-saku-bahasa', [App\Http\Controllers\BeeSmartController::class, 'bukuSaku'])->name('bee.buku-saku');
Route::get('/buku-saku-bahasa/{id}', [App\Http\Controllers\BeeSmartController::class, 'bukuSakuShow'])->name('bee.buku-saku.show');
Route::post('/buku-saku-bahasa/{id}/claim', [App\Http\Controllers\BeeSmartController::class, 'claimPoint'])->middleware('throttle:10,1')->name('bee.buku-saku.claim');

// --- EVALUASI BEE SMART (TRIWULAN & SEMESTER) — PUBLIK, CUKUP NIS/NISN ---
Route::get('/evaluasi-bee', [BeeEvaluasiController::class, 'masuk'])->middleware('throttle:60,1')->name('evaluasi.masuk');
Route::post('/evaluasi-bee', [BeeEvaluasiController::class, 'verifikasi'])->middleware('throttle:20,1')->name('evaluasi.verifikasi');
Route::get('/evaluasi-bee/sesi', [BeeEvaluasiController::class, 'sesi'])->name('evaluasi.sesi');
Route::post('/evaluasi-bee/mulai', [BeeEvaluasiController::class, 'mulai'])->middleware('throttle:30,1')->name('evaluasi.mulai');
Route::get('/evaluasi-bee/{kode}', [BeeEvaluasiController::class, 'kerjakan'])->name('evaluasi.kerjakan');
Route::post('/evaluasi-bee/{kode}/simpan', [BeeEvaluasiController::class, 'simpan'])->middleware('throttle:300,1')->name('evaluasi.simpan');
Route::post('/evaluasi-bee/{kode}/selesai', [BeeEvaluasiController::class, 'selesai'])->middleware('throttle:20,1')->name('evaluasi.selesai');
Route::get('/evaluasi-bee/{kode}/hasil', [BeeEvaluasiController::class, 'hasil'])->name('evaluasi.hasil');

// --- RUTE DASHBOARD UTAMA (IKHTISAR) ---
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// --- RUTE PROFIL PUBLIK ---
Route::get('/siswa/profil/{nisn}', [SiswaController::class, 'showPublic'])->name('siswa.public');

// =====================================================================
// PORTAL ORANG TUA (publik, 30 Sep 2026)
// Orang tua masuk dengan NISN + tanggal lahir anak (ddmmyyyy), lalu melihat
// portofolio anaknya. Hanya-baca; satu NISN = satu anak.
// =====================================================================
Route::get('/ortu', [App\Http\Controllers\PortalOrtuController::class, 'masuk'])->name('ortu.masuk');
Route::post('/ortu/masuk', [App\Http\Controllers\PortalOrtuController::class, 'proses'])
    ->middleware('throttle:30,1')->name('ortu.proses');
Route::get('/ortu/dasbor', [App\Http\Controllers\PortalOrtuController::class, 'dasbor'])->name('ortu.dasbor');
Route::get('/ortu/rapor', [App\Http\Controllers\PortalOrtuController::class, 'rapor'])->name('ortu.rapor');
// Rapor resmi yang sudah ada dipanggil kembali untuk anak sendiri (lihat PortalOrtuController).
Route::get('/ortu/rapor/student-root', [App\Http\Controllers\PortalOrtuController::class, 'raporStudentRoot'])->name('ortu.rapor.sr');
Route::get('/ortu/rapor/adab', [App\Http\Controllers\PortalOrtuController::class, 'raporAdab'])->name('ortu.rapor.adab');
Route::get('/ortu/rapor/diniyah', [App\Http\Controllers\PortalOrtuController::class, 'raporDiniyah'])->name('ortu.rapor.diniyah');
Route::post('/ortu/keluar', [App\Http\Controllers\PortalOrtuController::class, 'keluar'])->name('ortu.keluar');

// --- RUTE VERIFIKASI ARSIP PUBLIK ---
Route::get('/arsip/{id}', [ArsipSuratController::class, 'show'])->name('arsip.show')->where('id', '[0-9]+'); 

// --- SEMUA RUTE DENGAN LOGIN (AUTH UMUM) ---
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Rute untuk kembali ke akun asli (Leave Impersonate)
    Route::get('/impersonate/leave', [App\Http\Controllers\KelolaAkunController::class, 'leaveImpersonate'])->name('impersonate.leave');
});

// --- 1. MODUL E-ARSIP SEKOLAH ---
Route::middleware(['auth', 'permission:buka-menu-arsip'])->group(function () {
    Route::delete('/arsip/bulk', [ArsipSuratController::class, 'destroyBulk'])->name('arsip.destroyBulk');
    Route::post('/arsip/bulk-export', [ArsipSuratController::class, 'exportBulk'])->name('arsip.exportBulk');
    Route::get('/arsip', [ArsipSuratController::class, 'index'])->name('arsip.index');
    Route::get('/arsip/tambah', [ArsipSuratController::class, 'create'])->name('arsip.create');
    Route::post('/arsip', [ArsipSuratController::class, 'store'])->name('arsip.store');
    Route::get('/arsip/{id}/edit', [ArsipSuratController::class, 'edit'])->name('arsip.edit')->where('id', '[0-9]+');
    Route::put('/arsip/{id}', [ArsipSuratController::class, 'update'])->name('arsip.update')->where('id', '[0-9]+');
    Route::delete('/arsip/{id}', [ArsipSuratController::class, 'destroy'])->name('arsip.destroy')->where('id', '[0-9]+');
});

// --- 2. MODUL PENGATURAN WEB ---
Route::middleware(['auth', 'permission:buka-menu-pengaturan'])->group(function () {
    Route::get('/pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan.edit');
    Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
});

// --- 3. MODUL DATA SISWA ---
Route::middleware(['auth', 'permission:buka-menu-siswa'])->group(function () {
    Route::get('/siswa', [SiswaController::class, 'index'])->name('siswa.index');
    Route::get('/siswa/tambah', [SiswaController::class, 'create'])->name('siswa.create');
    Route::post('/siswa/tambah', [SiswaController::class, 'store'])->name('siswa.store');
    Route::get('/siswa/import', [SiswaController::class, 'importForm'])->name('siswa.import');
    Route::post('/siswa/import', [SiswaController::class, 'prosesImport'])->name('siswa.prosesImport');
    Route::get('/siswa/import/template', [SiswaController::class, 'downloadTemplate'])->name('siswa.downloadTemplate');
    Route::get('/siswa/import/pratinjau', [SiswaController::class, 'pratinjau'])->name('siswa.pratinjau');
    Route::post('/siswa/import/eksekusi', [SiswaController::class, 'eksekusiImpor'])->name('siswa.eksekusiImpor');
    Route::get('/siswa/import/laporan', [SiswaController::class, 'laporanImpor'])->name('siswa.laporanImpor');

    // --- EKSPOR & CETAK ---
    Route::get('/siswa/ekspor', [SiswaController::class, 'ekspor'])->name('siswa.ekspor');
    Route::get('/siswa/cetak', [SiswaController::class, 'cetak'])->name('siswa.cetak');
    Route::get('/siswa/{id}/kartu', [SiswaController::class, 'kartu'])->where('id', '[0-9]+')->name('siswa.kartu');

    // --- REKAM JEJEK SISWA (30 Sep 2026) ---
    // Satu halaman merangkum siswa dari semua program: poin karakter Student
    // Root, project & portofolio, kebersihan/absensi asrama, penilaian Adab &
    // Keasramaan, catatan rapot. Hanya baca; penyuntingan tetap di /siswa/{id}.
    Route::get('/siswa/{id}/rekam-jejak', [App\Http\Controllers\RekamJejakController::class, 'siswa'])
        ->where('id', '[0-9]+')->name('siswa.rekamJejak');
    Route::get('/siswa/{id}/rekam-jejak/ringkas', [App\Http\Controllers\RekamJejakController::class, 'ringkas'])
        ->where('id', '[0-9]+')->name('siswa.rekamJejak.ringkas');

    Route::post('/siswa/bulk-action', [SiswaController::class, 'bulkAction'])->name('siswa.bulk_action');

    // --- TONG SAMPAH DATA SISWA ---
    // Hapus = pindah ke tong sampah (soft delete, masih bisa dipulihkan).
    // Hapus permanen hanya lewat halaman tong sampah & butuh izin khusus.
    Route::get('/siswa/tong-sampah', [SiswaController::class, 'trash'])->name('siswa.trash');
    Route::post('/siswa/tong-sampah/{id}/pulihkan', [SiswaController::class, 'restore'])
        ->where('id', '[0-9]+')->name('siswa.restore');
    Route::delete('/siswa/tong-sampah/{id}', [SiswaController::class, 'forceDestroy'])
        ->where('id', '[0-9]+')
        ->middleware('permission:hapus-permanen-siswa')
        ->name('siswa.forceDestroy');
    Route::get('/siswa/{id}/edit', [SiswaController::class, 'edit'])->name('siswa.edit')->where('id', '[0-9]+');
    Route::put('/siswa/{id}', [SiswaController::class, 'update'])->name('siswa.update')->where('id', '[0-9]+');
    Route::delete('/siswa/{id}', [SiswaController::class, 'destroy'])->name('siswa.destroy')->where('id', '[0-9]+');
    Route::get('/siswa/{id}', [SiswaController::class, 'show'])->name('siswa.show')->where('id', '[0-9]+');
});

// --- 3b. KELOLA KELAS (daftar/pengelompokan kelas yang dipakai Data Siswa) ---
Route::middleware(['auth', 'permission:buka-menu-siswa'])->group(function () {
    Route::get('/kelas', [KelasController::class, 'index'])->name('kelas.index');
    Route::post('/kelas', [KelasController::class, 'store'])->name('kelas.store');
    Route::get('/kelas/{id}/edit', [KelasController::class, 'edit'])->where('id', '[0-9]+')->name('kelas.edit');
    Route::put('/kelas/{id}', [KelasController::class, 'update'])->where('id', '[0-9]+')->name('kelas.update');
    Route::delete('/kelas/{id}', [KelasController::class, 'destroy'])->where('id', '[0-9]+')->name('kelas.destroy');
});

// --- 3c. TAHUN AJARAN (satu tahun aktif dipakai sebagai bawaan aplikasi) ---
Route::middleware(['auth', 'permission:buka-menu-siswa'])->group(function () {
    Route::get('/tahun-ajaran', [TahunAjaranController::class, 'index'])->name('tahun-ajaran.index');
    Route::post('/tahun-ajaran', [TahunAjaranController::class, 'store'])->name('tahun-ajaran.store');
    Route::get('/tahun-ajaran/{id}/edit', [TahunAjaranController::class, 'edit'])->where('id', '[0-9]+')->name('tahun-ajaran.edit');
    Route::put('/tahun-ajaran/{id}', [TahunAjaranController::class, 'update'])->where('id', '[0-9]+')->name('tahun-ajaran.update');
    Route::post('/tahun-ajaran/{id}/aktifkan', [TahunAjaranController::class, 'aktifkan'])->where('id', '[0-9]+')->name('tahun-ajaran.aktifkan');
    Route::delete('/tahun-ajaran/{id}', [TahunAjaranController::class, 'destroy'])->where('id', '[0-9]+')->name('tahun-ajaran.destroy');
});

// --- 4. PENILAIAN KARAKTER (Adab & Keasramaan) ---
// ALUR SEDERHANA (19 Sep 2026): pengelola membuka sesi -> musyrif mengisi SATU formulir per
// santri (bagian A Adab + B Keasramaan) -> cetak rapor per kamar binaan.
Route::middleware(['auth', 'permission:buka-menu-penilaian'])->group(function () {
    Route::get('/penilaian', function () {
        $user = auth()->user();

        if ($user->can('nilai-adab') || $user->can('nilai-keasramaan')) {
            return redirect()->route('penilaian.isi.rapor');
        }

        if ($user->can('kelola-sesi-rapor')) {
            return redirect()->route('penilaian.sesi-rapor');
        }

        return redirect()->route('penilaian.rekap');
    })->name('penilaian.index');

    // ---- Isi rapor (musyrif/musyrifah; hak diperiksa di controller) ----
    Route::get('/penilaian/isi-rapor', [PenilaianIsiRaporController::class, 'index'])->name('penilaian.isi.rapor');
    Route::get('/penilaian/isi-rapor/kamar/{kamarId}', [PenilaianIsiRaporController::class, 'kamar'])->where('kamarId', '[0-9]+')->name('penilaian.isi.kamar');
    Route::get('/penilaian/isi-rapor/siswa/{siswaId}', [PenilaianIsiRaporController::class, 'form'])->where('siswaId', '[0-9]+')->name('penilaian.isi.form');
    Route::post('/penilaian/isi-rapor/siswa/{siswaId}', [PenilaianIsiRaporController::class, 'simpan'])->where('siswaId', '[0-9]+')->name('penilaian.isi.simpan');

    // ---- Sesi & progres (Super Admin, Tata Usaha, Kepala Sekolah, Kepala Diniyah) ----
    Route::middleware('permission:kelola-sesi-rapor')->group(function () {
        Route::get('/penilaian/sesi-rapor', [PenilaianSesiRaporController::class, 'index'])->name('penilaian.sesi-rapor');
        Route::post('/penilaian/sesi-rapor/buka', [PenilaianSesiRaporController::class, 'buka'])->name('penilaian.sesi-rapor.buka');
        Route::post('/penilaian/sesi-rapor/tutup', [PenilaianSesiRaporController::class, 'tutup'])->name('penilaian.sesi-rapor.tutup');
    });

    // ---- Cetak rapor (musyrif = kamar binaannya; pengelola = semua kamar) ----
    Route::get('/penilaian/cetak', [PenilaianRaporController::class, 'cetakPilih'])->name('penilaian.cetak');

    // Rekap & rincian: siapa pun yang boleh membuka menu penilaian (mis. Tata Usaha, Kepala Sekolah).
    Route::get('/penilaian/rekap', [PenilaianRekapController::class, 'index'])->name('penilaian.rekap');
    Route::get('/penilaian/rekap/ekspor', [PenilaianRekapController::class, 'ekspor'])->name('penilaian.rekap.ekspor');
    Route::get('/penilaian/siswa/{id}', [PenilaianRekapController::class, 'siswa'])->where('id', '[0-9]+')->name('penilaian.siswa');
    Route::get('/penilaian/kelengkapan', [PenilaianKelengkapanController::class, 'index'])->name('penilaian.kelengkapan');

    Route::get('/penilaian/rapot', [PenilaianRaporController::class, 'index'])->name('penilaian.rapot');
    Route::get('/penilaian/rapot/cetak', [PenilaianRaporController::class, 'cetak'])->name('penilaian.rapot.cetak');

    // ---- Rute LAMA (17 Sep 2026) — tetap hidup supaya bookmark/tautan lama tidak 404,
    //      semuanya dialihkan ke alur baru. ----
    Route::get('/penilaian/{jenis}', fn () => redirect()->route('penilaian.isi.rapor'))
        ->where('jenis', 'adab|keasramaan')->name('penilaian.isi');
    Route::post('/penilaian/{jenis}/sesi', [PenilaianIsiController::class, 'buatSesi'])
        ->where('jenis', 'adab|keasramaan')->name('penilaian.sesi.buat');
    Route::get('/penilaian/sesi/{id}', fn () => redirect()->route('penilaian.isi.rapor'))
        ->where('id', '[0-9]+')->name('penilaian.sesi');
    Route::get('/penilaian/sesi/{id}/siswa/{siswaId}', fn ($id, $siswaId) => redirect()->route('penilaian.isi.form', $siswaId))
        ->where(['id' => '[0-9]+', 'siswaId' => '[0-9]+'])->name('penilaian.sesi.form');
    Route::post('/penilaian/sesi/{id}/siswa/{siswaId}', [PenilaianIsiController::class, 'simpan'])
        ->where(['id' => '[0-9]+', 'siswaId' => '[0-9]+'])->name('penilaian.sesi.simpan');
    Route::get('/penilaian/sesi/{id}/kamar/{kamarId}', fn ($id, $kamarId) => redirect()->route('penilaian.isi.kamar', $kamarId))
        ->where(['id' => '[0-9]+', 'kamarId' => '[0-9]+'])->name('penilaian.sesi.kamar');
    Route::post('/penilaian/sesi/{id}/finalkan', [PenilaianIsiController::class, 'finalkan'])->where('id', '[0-9]+')->name('penilaian.sesi.finalkan');
    Route::post('/penilaian/sesi/{id}/buka', [PenilaianIsiController::class, 'buka'])->where('id', '[0-9]+')->name('penilaian.sesi.buka');
    Route::delete('/penilaian/sesi/{id}', [PenilaianIsiController::class, 'hapusSesi'])->where('id', '[0-9]+')->name('penilaian.sesi.hapus');
});

// Catatan rapor per santri (Adab & Keasramaan + Student Root) — dipakai halaman isian
// penilaian/santri dan riwayat poin Student Root. Hak tulis diperiksa di controller.
Route::middleware(['auth'])->group(function () {
    Route::post('/catatan-rapot', [App\Http\Controllers\CatatanRaportController::class, 'simpan'])->name('catatan.simpan');
    Route::delete('/catatan-rapot/{id}', [App\Http\Controllers\CatatanRaportController::class, 'hapus'])->where('id', '[0-9]+')->name('catatan.hapus');
});

// Master penilaian: pertanyaan, periode, ambang predikat (Tata Usaha / Super Admin).
Route::middleware(['auth', 'permission:kelola-master-penilaian'])->prefix('penilaian/master')->group(function () {
    Route::get('/', [PenilaianMasterController::class, 'index'])->name('penilaian.master');
    Route::post('/kriteria', [PenilaianMasterController::class, 'kriteriaStore'])->name('penilaian.master.kriteriaStore');
    Route::put('/kriteria/{id}', [PenilaianMasterController::class, 'kriteriaUpdate'])->where('id', '[0-9]+')->name('penilaian.master.kriteriaUpdate');
    Route::delete('/kriteria/{id}', [PenilaianMasterController::class, 'kriteriaDestroy'])->where('id', '[0-9]+')->name('penilaian.master.kriteriaDestroy');
    Route::post('/periode', [PenilaianMasterController::class, 'periodeStore'])->name('penilaian.master.periodeStore');
    Route::put('/periode/{id}', [PenilaianMasterController::class, 'periodeUpdate'])->where('id', '[0-9]+')->name('penilaian.master.periodeUpdate');
    Route::post('/periode/{id}/aktifkan', [PenilaianMasterController::class, 'periodeAktifkan'])->where('id', '[0-9]+')->name('penilaian.master.periodeAktifkan');
    Route::delete('/periode/{id}', [PenilaianMasterController::class, 'periodeDestroy'])->where('id', '[0-9]+')->name('penilaian.master.periodeDestroy');
    Route::post('/ambang', [PenilaianMasterController::class, 'ambangStore'])->name('penilaian.master.ambangStore');
});

// --- 5. PROJECT STUDENT ROOT (penilaian 5 tahap, jumlah project bebas per grup) ---
Route::middleware(['auth', 'permission:buka-menu-project-sr'])->prefix('project-sr')->group(function () {
    Route::get('/', [ProjectSrController::class, 'index'])->name('project-sr.index');
    Route::get('/rekap', [ProjectSrController::class, 'rekap'])->name('project-sr.rekap');
    Route::get('/rekap/ekspor', [ProjectSrController::class, 'ekspor'])->name('project-sr.ekspor');
    Route::post('/', [ProjectSrController::class, 'store'])->name('project-sr.store');

    // Master tahap & bobot (Tata Usaha / Super Admin)
    Route::get('/tahap/master', [ProjectSrController::class, 'master'])->name('project-sr.master');
    Route::post('/tahap/bobot', [ProjectSrController::class, 'masterSimpanSemua'])->name('project-sr.master.bobot');
    Route::put('/tahap/master/{id}', [ProjectSrController::class, 'masterUpdate'])->where('id', '[0-9]+')->name('project-sr.master.update');

    // Portofolio: disusun setelah seluruh tahap project tuntas
    Route::get('/portofolio', [ProjectSrController::class, 'portofolioIndex'])->name('project-sr.portofolio.index');
    Route::get('/{id}/portofolio', [ProjectSrController::class, 'portofolio'])->where('id', '[0-9]+')->name('project-sr.portofolio');
    Route::post('/{id}/portofolio', [ProjectSrController::class, 'portofolioSimpan'])->where('id', '[0-9]+')->name('project-sr.portofolio.simpan');
    Route::delete('/{id}/portofolio/foto/{dokumenId}', [ProjectSrController::class, 'dokumenHapus'])->where(['id' => '[0-9]+', 'dokumenId' => '[0-9]+'])->name('project-sr.portofolio.dokumenHapus');
    Route::get('/{id}/portofolio/cetak', [ProjectSrController::class, 'portofolioCetak'])->where('id', '[0-9]+')->name('project-sr.portofolio.cetak');

    Route::get('/{id}', [ProjectSrController::class, 'show'])->where('id', '[0-9]+')->name('project-sr.show');
    Route::put('/{id}', [ProjectSrController::class, 'update'])->where('id', '[0-9]+')->name('project-sr.update');
    Route::delete('/{id}', [ProjectSrController::class, 'destroy'])->where('id', '[0-9]+')->name('project-sr.destroy');
    Route::post('/{id}/nilai', [ProjectSrController::class, 'simpanNilai'])->where('id', '[0-9]+')->name('project-sr.simpanNilai');
    Route::post('/{id}/nilai-rata', [ProjectSrController::class, 'nilaiRata'])->where('id', '[0-9]+')->name('project-sr.nilaiRata');
    Route::post('/{id}/tahap', [ProjectSrController::class, 'simpanTahap'])->where('id', '[0-9]+')->name('project-sr.tahap');
});

Route::middleware(['auth', 'permission:buka-menu-siswa'])->group(function () {
    Route::get('/kenaikan-kelas', [KenaikanKelasController::class, 'index'])->name('kenaikan.index');
    Route::post('/kenaikan-kelas', [KenaikanKelasController::class, 'proses'])->name('kenaikan.proses');
});

// --- 4. MODUL KELOLA AKUN ---
Route::middleware(['auth', 'permission:buka-menu-kelola-akun'])->group(function () {
    Route::get('/kelola-akun', [App\Http\Controllers\KelolaAkunController::class, 'index'])->name('kelola-akun.index');
    Route::put('/kelola-akun/user/{id}', [App\Http\Controllers\KelolaAkunController::class, 'updateUser'])->name('kelola-akun.updateUser');
    
    // --- TAMBAHAN RUTE BULK ACTION ---
    Route::put('/kelola-akun/bulk-user', [App\Http\Controllers\KelolaAkunController::class, 'bulkUpdateUser'])->name('kelola-akun.bulkUpdateUser');

    // NIPA (Nomor Induk Pegawai Arafah) — diisi/diperbaiki oleh admin
    Route::put('/kelola-akun/nipa/{id}', [App\Http\Controllers\KelolaAkunController::class, 'updateNipa'])->name('kelola-akun.updateNipa');
    
    Route::put('/kelola-akun/matrix', [App\Http\Controllers\KelolaAkunController::class, 'updateMatrix'])->name('kelola-akun.updateMatrix');
    Route::post('/kelola-akun/permission', [App\Http\Controllers\KelolaAkunController::class, 'storePermission'])->name('kelola-akun.storePermission');
    
    // --- FITUR IMPERSONATE (Hanya untuk yang bisa buka kelola akun) ---
    Route::get('/impersonate/{id}', [App\Http\Controllers\KelolaAkunController::class, 'impersonate'])->name('impersonate');
});


// =====================================================================
// TRIK BYPASS STORAGE GANDA (MEMPERBAIKI SEMUA GAMBAR LAMA & BARU)
// =====================================================================

// Melayani file storage publik via /berkas/... (satu-satunya prefix yang dipakai aplikasi).
// CATATAN 2026-09: framework Laravel 12 punya rute internal '/storage/{path}' (storage.local)
// yang menimpa & mem-403 rute aplikasi => jangan pernah definisikan rute /storage sendiri;
// semua tautan file memakai /berkas/ (lihat layouts/*, profile, view lama).
//
// PERBAIKAN 18 Sep 2026: rute /berkas/ DIPINDAH ke routes/berkas.php dan dimuat
// di bootstrap/app.php TANPA grup middleware "web" (tanpa sesi/CSRF), karena
// permintaan berkas yang datang tanpa cookie (perangkat TV, iframe lintas-situs,
// crawler) sebelumnya membuat sesi baru + Set-Cookie sesi baru yang bisa menimpa
// sesi pengguna yang sedang login ("login berhasil tapi balik ke halaman login",
// "419 Page Expired"). Jangan kembalikan rute ini ke file ini.
// =====================================================================


// --- RUTE UTILITAS & SETUP MATRIKS (KHUSUS SUPER ADMIN) ---
Route::middleware(['auth', 'role:Super Admin'])->group(function () {
Route::get('/setup-modul', function() {
    $moduls = ['buka-menu-arsip', 'buka-menu-siswa', 'buka-menu-pengaturan', 'buka-menu-kelola-akun'];
    foreach($moduls as $m) {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $m]);
    }
    app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    return 'BERHASIL! 4 Modul Utama sudah disiapkan ke dalam Matriks. Silakan refresh halaman Kelola Akun Anda.';
});

// --- RUTE UTILITAS (Pembersih Cache) ---
Route::get('/clear-cache', function() {
    \Illuminate\Support\Facades\Artisan::call('route:clear');
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    return 'Cache berhasil dibersihkan! Silakan tekan tombol kembali (back) dan coba lagi fiturnya.';
});

// --- RUTE UTILITAS (Sinkronisasi & Pembersih Data Yatim) ---
Route::get('/sinkron-database', function() {
    try {
        // 0. Ambil ID siswa yang benar-benar aktif (Abaikan yang kena Soft Deletes)
        $querySiswaAktif = DB::table('siswas');
        if (Schema::hasColumn('siswas', 'deleted_at')) {
            $querySiswaAktif->whereNull('deleted_at');
        }
        $validStudentIds = $querySiswaAktif->pluck('id');

        // 1. HAPUS DATA YATIM DI TABEL POIN
        $hapusYatimPoin = DB::table('sr_point_entries')
            ->whereNotIn('student_id', $validStudentIds)
            ->delete();

        // 2. HAPUS DATA YATIM DI TABEL ANGGOTA GRUP
        $hapusYatimGrup = 0;
        if (Schema::hasTable('sr_group_members')) {
            $hapusYatimGrup = DB::table('sr_group_members')
                ->whereNotIn('student_id', $validStudentIds)
                ->delete();
        }

        // 3. PINDAHKAN POIN LAMA KE GRUP YANG BARU (Update Sinkronisasi)
        //    CATATAN 2026-09: kolom cache total_poin (siswas/sr_groups) TIDAK dipakai lagi —
        //    semua perhitungan memakai SUM live, jadi tidak ada update kolom hantu di sini.
        $updateGrup = 0;
        if (Schema::hasColumn('sr_point_entries', 'group_id')) {
            $anggotaGrup = DB::table('sr_group_members')->whereNull('tanggal_keluar')->get();
                
            foreach($anggotaGrup as $anggota) {
                $affected = DB::table('sr_point_entries')
                    ->where('student_id', $anggota->student_id)
                    ->where(function($q) use ($anggota) {
                        $q->whereNull('group_id')
                          ->orWhere('group_id', '!=', $anggota->group_id);
                    })
                    ->update(['group_id' => $anggota->group_id]);
                $updateGrup += $affected;
            }
        }

        return "
            <div style='font-family: sans-serif; padding: 40px; max-width: 600px; margin: 0 auto; line-height: 1.6;'>
                <h2 style='color: #16a34a;'>✅ SINKRONISASI DATABASE BERHASIL!</h2>
                <ul style='font-size: 16px; color: #334155; background: #f8fafc; padding: 20px 40px; border-radius: 10px;'>
                    <li style='margin-bottom: 10px;'>🗑️ <b>$hapusYatimPoin</b> riwayat poin dari siswa yang terhapus berhasil dibersihkan.</li>
                    <li style='margin-bottom: 10px;'>🧹 <b>$hapusYatimGrup</b> data anggota grup usang berhasil dihapus.</li>
                    <li style='margin-bottom: 10px;'>🔄 <b>$updateGrup</b> riwayat poin lama disinkronkan ke grup saat ini.</li>
                </ul>
                <a href='/' style='display: inline-block; margin-top: 20px; padding: 10px 20px; background: #1e3a8a; color: white; text-decoration: none; border-radius: 8px; font-weight: bold;'>Kembali ke Aplikasi</a>
            </div>
        ";
                
    } catch (\Exception $e) {
        return "Terjadi Kesalahan: " . $e->getMessage();
    }
});
});

// ==========================================
// MODUL STUDENT ROOT
// ==========================================
Route::middleware(['auth'])->group(function () {
    
    // Halaman 1: Form Input Poin Sikap (Bisa diakses semua role yang login)
    Route::get('student-root/input-poin', [App\Http\Controllers\SrPointEntryController::class, 'create'])->name('sr.poin.create');
    Route::post('student-root/input-poin', [App\Http\Controllers\SrPointEntryController::class, 'store'])->name('sr.poin.store');
    
    // Rute Histori Poin Siswa (Untuk tombol Lihat History)
    Route::get('student-root/poin/history/{id}', [App\Http\Controllers\SrPointEntryController::class, 'history'])->name('sr.poin.history');

    // Rapor Student Root — dicetak per siswa oleh MENTOR grupnya sendiri (17 Sep 2026).
    // Pengawas (Super Admin / Kepala Diniyah / Kepala Sekolah / Tata Usaha) boleh mencetak semua santri.
    Route::get('student-root/rapot', [App\Http\Controllers\SrRaporController::class, 'index'])->name('sr.rapot');
    Route::get('student-root/rapot/cetak', [App\Http\Controllers\SrRaporController::class, 'cetak'])->name('sr.rapot.cetak');

    // =================================================================
    //  STATISTIK STUDENT ROOT (1 Okt 2026) — BACA-SAJA.
    //  Membandingkan bulan ke bulan (naik/turun poin, santri yang dapat
    //  plus & minus), aktivitas terbanyak + catatannya, sebaran kelas/grup,
    //  dan panel kualitas data. Hak akses diperiksa di controller:
    //  pengawas (Super Admin/Kepala Diniyah/Kepala Sekolah/TU) melihat semua,
    //  mentor hanya grup binaannya. Tanpa izin baru.
    // =================================================================
    Route::middleware('permission:buka-menu-master-student-root|buka-menu-grup-binaan')->group(function () {
        Route::get('student-root/statistik', [App\Http\Controllers\SrStatistikController::class, 'index'])->name('sr.statistik');
        Route::get('student-root/statistik/cetak', [App\Http\Controllers\SrStatistikController::class, 'cetak'])->name('sr.statistik.cetak');
        Route::get('student-root/statistik/ekspor', [App\Http\Controllers\SrStatistikController::class, 'ekspor'])->name('sr.statistik.ekspor');
    });

    // =================================================================
    //  MODUL DINIYAH (1 Okt 2026) — mata pelajaran, nilai, absensi, rapor Arab
    //  Kepala Diniyah: menetapkan mapel & periode.
    //  Musyrif/musyrifah: mengisi nilai & absensi (hanya kamar binaannya).
    //  Guru pengampu: boleh mengoreksi nilai mapel yang diampu.
    // =================================================================
    Route::middleware('permission:buka-menu-diniyah')->group(function () {
        // Mata pelajaran — hanya Kepala Diniyah (izin kelola-mapel-diniyah)
        Route::middleware('permission:kelola-mapel-diniyah')->group(function () {
            Route::get('diniyah/mapel', [App\Http\Controllers\DiniyahMapelController::class, 'index'])->name('diniyah.mapel');
            Route::post('diniyah/mapel', [App\Http\Controllers\DiniyahMapelController::class, 'store'])->name('diniyah.mapel.simpan');
            Route::put('diniyah/mapel/{id}', [App\Http\Controllers\DiniyahMapelController::class, 'update'])->where('id', '[0-9]+')->name('diniyah.mapel.perbarui');
            Route::patch('diniyah/mapel/{id}/status', [App\Http\Controllers\DiniyahMapelController::class, 'status'])->where('id', '[0-9]+')->name('diniyah.mapel.status');

            // Jadwal mingguan per mapel + susun pertemuan dari kalender semester.
            Route::get('diniyah/jadwal', [App\Http\Controllers\DiniyahJadwalController::class, 'index'])->name('diniyah.jadwal');
            Route::post('diniyah/jadwal', [App\Http\Controllers\DiniyahJadwalController::class, 'store'])->name('diniyah.jadwal.simpan');
            Route::post('diniyah/jadwal/susun', [App\Http\Controllers\DiniyahJadwalController::class, 'susun'])->name('diniyah.jadwal.susun');
            Route::post('diniyah/jadwal/borongan', [App\Http\Controllers\DiniyahJadwalController::class, 'borongan'])->name('diniyah.jadwal.borongan');
            Route::delete('diniyah/jadwal/{id}', [App\Http\Controllers\DiniyahJadwalController::class, 'destroy'])->where('id', '[0-9]+')->name('diniyah.jadwal.hapus');
        });

        // Periode (semester) — Kepala Diniyah
        Route::middleware('permission:kelola-periode-diniyah')->group(function () {
            Route::get('diniyah/periode', [App\Http\Controllers\DiniyahPeriodeController::class, 'index'])->name('diniyah.periode');
            Route::post('diniyah/periode', [App\Http\Controllers\DiniyahPeriodeController::class, 'store'])->name('diniyah.periode.simpan');
            Route::patch('diniyah/periode/{id}/buka', [App\Http\Controllers\DiniyahPeriodeController::class, 'buka'])->where('id', '[0-9]+')->name('diniyah.periode.buka');
            Route::patch('diniyah/periode/{id}/tutup', [App\Http\Controllers\DiniyahPeriodeController::class, 'tutup'])->where('id', '[0-9]+')->name('diniyah.periode.tutup');
            Route::patch('diniyah/periode/{id}/kehadiran', [App\Http\Controllers\DiniyahPeriodeController::class, 'kehadiran'])->where('id', '[0-9]+')->name('diniyah.periode.kehadiran');

            // Kalender semester + hari libur (dasar "pertemuan yang seharusnya ada").
            Route::patch('diniyah/periode/{id}/kalender', [App\Http\Controllers\DiniyahPeriodeController::class, 'kalender'])->where('id', '[0-9]+')->name('diniyah.periode.kalender');
            Route::post('diniyah/periode/{id}/libur', [App\Http\Controllers\DiniyahPeriodeController::class, 'liburTambah'])->where('id', '[0-9]+')->name('diniyah.periode.libur.tambah');
            Route::delete('diniyah/periode/{id}/libur/{liburId}', [App\Http\Controllers\DiniyahPeriodeController::class, 'liburHapus'])->where(['id' => '[0-9]+', 'liburId' => '[0-9]+'])->name('diniyah.periode.libur.hapus');

            // Nama Arab Kepala Kulliyyat untuk blok tanda tangan rapor diniyah
            Route::get('diniyah/tanda-tangan', [App\Http\Controllers\DiniyahTandaTanganController::class, 'index'])->name('diniyah.tanda-tangan');
            Route::post('diniyah/tanda-tangan', [App\Http\Controllers\DiniyahTandaTanganController::class, 'simpan'])->name('diniyah.tanda-tangan.simpan');
        });

        // Nilai — musyrif/musyrifah mengisi, guru pengampu mengoreksi
        Route::middleware('permission:nilai-diniyah')->group(function () {
            Route::get('diniyah/nilai', [App\Http\Controllers\DiniyahNilaiController::class, 'index'])->name('diniyah.nilai');
            Route::post('diniyah/nilai', [App\Http\Controllers\DiniyahNilaiController::class, 'simpan'])->name('diniyah.nilai.simpan');
        });

        // Absensi — per pertemuan kajian
        Route::middleware('permission:absensi-diniyah')->group(function () {
            Route::get('diniyah/absensi', [App\Http\Controllers\DiniyahAbsensiController::class, 'index'])->name('diniyah.absensi');
            Route::post('diniyah/absensi/pertemuan', [App\Http\Controllers\DiniyahAbsensiController::class, 'simpanPertemuan'])->name('diniyah.absensi.pertemuan');
            Route::post('diniyah/absensi', [App\Http\Controllers\DiniyahAbsensiController::class, 'simpanAbsensi'])->name('diniyah.absensi.simpan');
            Route::post('diniyah/absensi/semua-hadir', [App\Http\Controllers\DiniyahAbsensiController::class, 'isiSemuaHadir'])->name('diniyah.absensi.semuaHadir');

            // Rekap satu semester: seluruh pertemuan, pertemuan yang belum lengkap,
            // dan koreksi per santri. Didaftarkan SEBELUM `rekap/{id}`.
            Route::get('diniyah/absensi/rekap', [App\Http\Controllers\DiniyahAbsensiController::class, 'rekap'])->name('diniyah.absensi.rekap');
            Route::get('diniyah/absensi/rekap/ekspor', [App\Http\Controllers\DiniyahAbsensiController::class, 'rekapEkspor'])->name('diniyah.absensi.rekap.ekspor');
            Route::get('diniyah/absensi/rekap/{id}', [App\Http\Controllers\DiniyahAbsensiController::class, 'rekapSiswa'])->where('id', '[0-9]+')->name('diniyah.absensi.rekap.siswa');
            Route::post('diniyah/absensi/rekap/{id}', [App\Http\Controllers\DiniyahAbsensiController::class, 'simpanRekapSiswa'])->where('id', '[0-9]+')->name('diniyah.absensi.rekap.simpan');
            Route::post('diniyah/absensi/lengkapi', [App\Http\Controllers\DiniyahAbsensiController::class, 'isiCepat'])->name('diniyah.absensi.lengkapi');
        });

        // Rapor berbahasa Arab — semua pemegang buka-menu-diniyah boleh melihat;
        // cetak dibatasi izin cetak-rapor-diniyah atau cetak-rapot-semua-siswa (Musyrif;
        // cakupan santri diatur controller).
        Route::get('diniyah/rapor', [App\Http\Controllers\DiniyahRaporController::class, 'index'])->name('diniyah.rapor');
        Route::get('diniyah/rapor/cetak', [App\Http\Controllers\DiniyahRaporController::class, 'cetak'])
            ->middleware('permission:cetak-rapor-diniyah|cetak-rapot-semua-siswa')->name('diniyah.rapor.cetak');

        // Pembinaan khusus (pengganti sementara rekap kehadiran di rapor).
        // Cakupan santri & hak mengisi diperiksa di dalam controller.
        Route::get('diniyah/pembinaan', [App\Http\Controllers\DiniyahPembinaanController::class, 'index'])->name('diniyah.pembinaan');
        Route::get('diniyah/pembinaan/siswa/{siswa}', [App\Http\Controllers\DiniyahPembinaanController::class, 'form'])
            ->whereNumber('siswa')->name('diniyah.pembinaan.siswa');
        Route::post('diniyah/pembinaan/siswa/{siswa}', [App\Http\Controllers\DiniyahPembinaanController::class, 'simpan'])
            ->whereNumber('siswa')->name('diniyah.pembinaan.simpan');

        // LEDGER nilai per angkatan + peringkat (9 Des 2026).
        // Peringkat hanya ditampilkan untuk Kepala Diniyah/Kepsek/SA (controller).
        Route::get('diniyah/ledger', [App\Http\Controllers\DiniyahLedgerController::class, 'index'])->name('diniyah.ledger');
        Route::get('diniyah/ledger/ekspor', [App\Http\Controllers\DiniyahLedgerController::class, 'ekspor'])->name('diniyah.ledger.ekspor');
        Route::get('diniyah/ledger/cetak', [App\Http\Controllers\DiniyahLedgerController::class, 'cetak'])->name('diniyah.ledger.cetak');
        Route::post('diniyah/ledger/kunci', [App\Http\Controllers\DiniyahLedgerController::class, 'kunci'])
            ->middleware('permission:kelola-periode-diniyah')->name('diniyah.ledger.kunci');
        Route::delete('diniyah/ledger/{id}', [App\Http\Controllers\DiniyahLedgerController::class, 'buka'])
            ->whereNumber('id')->middleware('permission:kelola-periode-diniyah')->name('diniyah.ledger.buka');
    });

    // Halaman 2: Dashboard Karakter (Rekap Poin)
    Route::get('student-root/dashboard', [App\Http\Controllers\SrDashboardController::class, 'index'])->name('sr.dashboard');
    
    // Halaman 3: Manajemen Master Kriteria Poin (Terkunci oleh Matriks Akses)
    Route::resource('student-root/kriteria', App\Http\Controllers\SrPointCriteriaController::class)
        ->names('sr.kriteria')
        ->except(['create', 'show', 'edit', 'destroy'])
        ->middleware('permission:buka-menu-master-student-root');

    // Halaman 5: Manajemen Grup & Anggota (Terkunci oleh Matriks Akses)
    Route::resource('student-root/grup', App\Http\Controllers\SrGroupController::class)
        ->names('sr.grup')
        ->except(['create', 'edit'])
        ->middleware('permission:buka-menu-master-student-root');
        
    // Sub-rute untuk Menambah & Mengeluarkan Anggota Grup
    Route::post('student-root/grup/{id}/tambah-anggota', [App\Http\Controllers\SrGroupController::class, 'addMember'])
        ->name('sr.grup.addMember')
        ->middleware('permission:buka-menu-master-student-root');
    Route::put('student-root/grup/keluarkan-anggota/{member_id}', [App\Http\Controllers\SrGroupController::class, 'removeMember'])
        ->name('sr.grup.removeMember')
        ->middleware('permission:buka-menu-master-student-root');
        
    // Halaman 4: Grup Binaan Saya (Khusus Guru Mentor)
    Route::get('student-root/grup-binaan', [App\Http\Controllers\SrMyGroupController::class, 'index'])
        ->name('sr.mygroup')
        ->middleware('permission:buka-menu-grup-binaan');
    
    // --- Pengaturan Display TV ---
    Route::get('student-root/pengaturan-display', [App\Http\Controllers\SrDisplaySettingController::class, 'edit'])->name('sr.display.setting');
    Route::put('student-root/pengaturan-display', [App\Http\Controllers\SrDisplaySettingController::class, 'update'])->name('sr.display.update');
    
    // --- Rute Edit dan Hapus Poin ---
    Route::delete('/poin/{id}', [App\Http\Controllers\SrMyGroupController::class, 'destroy'])->name('poin.destroy');
    Route::put('/poin/{id}', [App\Http\Controllers\SrMyGroupController::class, 'update'])->name('poin.update');
    
    // ==========================================
    // MODUL ASRAMA (permission sesuai matriks Kelola Akun:
    // buka-menu-asrama = Musyrif & Kepala Diniyah;
    // buka-menu-manajemen-kamar = Kepala Diniyah saja)
    // ==========================================
    Route::prefix('asrama')->name('asrama.')->middleware('permission:buka-menu-asrama')->group(function () {
        
        // --- Dashboard Asrama ---
        Route::get('dashboard', [App\Http\Controllers\AsramaDashboardController::class, 'index'])->name('dashboard');

        // 0. Kamar Binaan Saya (Khusus Musyrif)
        Route::get('kamar-binaan', [App\Http\Controllers\AsramaKamarController::class, 'kamarBinaan'])->name('kamar.binaan');

        // 1. Manajemen Kamar (hanya pemegang buka-menu-manajemen-kamar)
        // Rute khusus didaftarkan SEBELUM resource supaya tidak tertangkap 'kamar/{kamar}'.
        Route::get('kamar-riwayat', [App\Http\Controllers\AsramaKamarController::class, 'riwayat'])
            ->name('kamar.riwayat')->middleware('permission:buka-menu-manajemen-kamar');
        Route::get('kamar-cetak', [App\Http\Controllers\AsramaKamarController::class, 'cetak'])
            ->name('kamar.cetak')->middleware('permission:buka-menu-manajemen-kamar');

        Route::resource('kamar', App\Http\Controllers\AsramaKamarController::class)
            ->middleware('permission:buka-menu-manajemen-kamar');
        Route::post('kamar/{id}/add-member', [App\Http\Controllers\AsramaKamarController::class, 'addMember'])
            ->name('kamar.addMember')->middleware('permission:buka-menu-manajemen-kamar');
        Route::put('kamar/member/{id}/remove', [App\Http\Controllers\AsramaKamarController::class, 'removeMember'])
            ->name('kamar.removeMember')->middleware('permission:buka-menu-manajemen-kamar');

        // 2. Penilaian Harian (Inspeksi)
        Route::get('penilaian', [App\Http\Controllers\AsramaPenilaianController::class, 'index'])->name('penilaian.index'); // Histori Penilaian
        Route::get('penilaian/hari-ini', [App\Http\Controllers\AsramaPenilaianController::class, 'hariIni'])->name('penilaian.hariIni'); // Halaman Sidak
        
        // --- Rute Reset Penilaian Hari Ini ---
        Route::post('penilaian/reset', [App\Http\Controllers\AsramaPenilaianController::class, 'reset'])->name('penilaian.reset');
        
        // --- Rute Konfirmasi Sebelum Finalisasi ---
        Route::get('penilaian/konfirmasi', [App\Http\Controllers\AsramaPenilaianController::class, 'konfirmasi'])->name('penilaian.konfirmasi'); 
        
        Route::post('penilaian/simpan-skor/{kamar_id}', [App\Http\Controllers\AsramaPenilaianController::class, 'simpanSkor'])->name('penilaian.simpanSkor'); 
        Route::post('penilaian/finalisasi', [App\Http\Controllers\AsramaPenilaianController::class, 'finalisasi'])->name('penilaian.finalisasi'); // Tombol Magic Eksekusi
        
        Route::post('penilaian/update-foto/{id}', [\App\Http\Controllers\AsramaPenilaianController::class, 'updateFoto'])->name('penilaian.update-foto');

        // 3. Peringkat Kebersihan Kamar per Bulan (rekap 5 kamar poin tertinggi)
        Route::get('peringkat', [\App\Http\Controllers\AsramaPeringkatController::class, 'index'])->name('peringkat');

        // --- Hapus lembar draft inspeksi yang menggantung (Tahap A) ---
        Route::delete('penilaian/draft/{id}', [App\Http\Controllers\AsramaPenilaianController::class, 'hapusDraft'])->name('penilaian.hapusDraft');

        // 4. ABSENSI ASRAMA (Tahap B) — musyrif: kamar binaan; Kepala Diniyah: semua kamar
        Route::get('absensi', [App\Http\Controllers\AsramaAbsensiController::class, 'index'])->name('absensi.index');
        Route::get('absensi/rekap', [App\Http\Controllers\AsramaAbsensiController::class, 'rekap'])->name('absensi.rekap');
        Route::get('absensi/kamar/{kamar_id}', [App\Http\Controllers\AsramaAbsensiController::class, 'form'])->name('absensi.form');
        Route::post('absensi/simpan', [App\Http\Controllers\AsramaAbsensiController::class, 'simpan'])->name('absensi.simpan');

        // 5. IZIN PULANG / KELUAR SANTRI (Tahap B)
        Route::get('izin', [App\Http\Controllers\AsramaIzinController::class, 'index'])->name('izin.index');
        Route::get('izin/baru', [App\Http\Controllers\AsramaIzinController::class, 'create'])->name('izin.create');
        Route::post('izin', [App\Http\Controllers\AsramaIzinController::class, 'store'])->name('izin.store');
        Route::get('izin/{id}/cetak', [App\Http\Controllers\AsramaIzinController::class, 'cetak'])->name('izin.cetak');
        Route::post('izin/{id}/setujui', [App\Http\Controllers\AsramaIzinController::class, 'setujui'])->name('izin.setujui');
        Route::post('izin/{id}/tolak', [App\Http\Controllers\AsramaIzinController::class, 'tolak'])->name('izin.tolak');
        Route::post('izin/{id}/kembali', [App\Http\Controllers\AsramaIzinController::class, 'kembali'])->name('izin.kembali');
        Route::delete('izin/{id}', [App\Http\Controllers\AsramaIzinController::class, 'destroy'])->name('izin.destroy');

        // 6. ANALITIK KAMAR + RAPOR ASRAMA PER SISWA (Tahap C)
        Route::get('analitik', [App\Http\Controllers\AsramaAnalitikController::class, 'index'])->name('analitik');
        Route::get('analitik/rapor', [App\Http\Controllers\AsramaAnalitikController::class, 'rapor'])->name('analitik.rapor');
    });

    // ==========================================
    // MODUL BEE SMART (BAHASA)
    // ==========================================
    Route::prefix('bee-smart')->name('bee.')->middleware('permission:buka-menu-bee-smart')->group(function () {
        Route::get('/', [App\Http\Controllers\BeeSmartController::class, 'index'])->name('index');
        Route::post('/minggu-baru', [App\Http\Controllers\BeeSmartController::class, 'storeWeek'])->name('storeWeek')->middleware('permission:kelola-bee-smart');
        Route::put('/status/{id}', [App\Http\Controllers\BeeSmartController::class, 'updateStatus'])->name('updateStatus')->middleware('permission:kelola-bee-smart');
        
        // --- EDIT JUDUL & HAPUS MODUL ---
        Route::put('/minggu/{id}', [App\Http\Controllers\BeeSmartController::class, 'updateWeek'])->name('updateWeek')->middleware('permission:kelola-bee-smart');
        Route::delete('/minggu/{id}', [App\Http\Controllers\BeeSmartController::class, 'destroyWeek'])->name('destroyWeek')->middleware('permission:kelola-bee-smart');
        
        // Rute Kelola & Input Kata
        Route::get('/kelola/{id}', [App\Http\Controllers\BeeSmartController::class, 'manage'])->name('manage')->middleware('permission:kelola-bee-smart');
        Route::post('/kelola/{id}/tambah', [App\Http\Controllers\BeeSmartController::class, 'storeVocab'])->name('storeVocab')->middleware('permission:kelola-bee-smart');
        Route::delete('/kosakata/{id}', [App\Http\Controllers\BeeSmartController::class, 'destroyVocab'])->name('destroyVocab')->middleware('permission:kelola-bee-smart');
        
        // --- Edit Teks Kosakata ---
        Route::put('/kosakata/{id}', [App\Http\Controllers\BeeSmartController::class, 'updateVocab'])->name('updateVocab')->middleware('permission:kelola-bee-smart');

        // --- GENERATE AUDIO (TTS) & TARGET KATA (2026-09) ---
        Route::post('/generate-audio', [App\Http\Controllers\BeeSmartController::class, 'generateAudio'])->name('generateAudio')->middleware('permission:kelola-bee-smart');
        Route::post('/minggu/{id}/generate-missing', [App\Http\Controllers\BeeSmartController::class, 'generateMissingAudio'])->name('generateMissingAudio')->where('id', '[0-9]+')->middleware('permission:kelola-bee-smart');
        Route::post('/vocab/{id}/audio/{field}', [App\Http\Controllers\BeeSmartController::class, 'generateVocabAudio'])->name('generateVocabAudio')->where('id', '[0-9]+')->where('field', '[A-Za-z_]+')->middleware('permission:kelola-bee-smart');
        Route::put('/batas/{id}', [App\Http\Controllers\BeeSmartController::class, 'updateBatas'])->name('updateBatas')->where('id', '[0-9]+')->middleware('permission:kelola-bee-smart');

        // --- Mode Presentasi Kelas (Interaktif) ---
        Route::get('/classroom', [App\Http\Controllers\BeeSmartController::class, 'classroom'])->name('classroom');

        // --- LAPORAN KLAIM (siapa sudah/belum klaim per modul & kelas) ---
        Route::get('/laporan', [App\Http\Controllers\BeeSmartController::class, 'laporan'])->name('laporan');
        Route::get('/laporan/ekspor', [App\Http\Controllers\BeeSmartController::class, 'laporanEkspor'])->name('laporan.ekspor');

        // --- Evaluasi triwulan & semester (dikelola guru) ---
        Route::get('/evaluasi', [BeeEvaluasiController::class, 'daftar'])->middleware('permission:kelola-bee-smart')->name('evaluasi');
        Route::post('/evaluasi', [BeeEvaluasiController::class, 'simpanPeriode'])->middleware('permission:kelola-bee-smart')->name('evaluasi.simpan');
        Route::delete('/evaluasi/{id}', [BeeEvaluasiController::class, 'hapus'])->middleware('permission:kelola-bee-smart')->name('evaluasi.hapus');
        Route::post('/evaluasi/{id}/salin', [BeeEvaluasiController::class, 'salin'])->middleware('permission:kelola-bee-smart')->name('evaluasi.salin');
        Route::get('/evaluasi/{id}/hasil', [BeeEvaluasiController::class, 'hasilGuru'])->middleware('permission:kelola-bee-smart')->name('evaluasi.hasil');
        Route::get('/evaluasi/{id}/hasil/ekspor', [BeeEvaluasiController::class, 'hasilEkspor'])->middleware('permission:kelola-bee-smart')->name('evaluasi.hasil.ekspor');
        Route::post('/evaluasi/{id}/buka-ulang/{siswa}', [BeeEvaluasiController::class, 'bukaUlang'])->middleware('permission:kelola-bee-smart')->name('evaluasi.bukaulang');
    });

});

require __DIR__.'/auth.php';