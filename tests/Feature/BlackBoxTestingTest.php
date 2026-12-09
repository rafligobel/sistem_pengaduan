<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\Gallery;
use App\Models\News;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlackBoxTestingTest extends TestCase
{
    use RefreshDatabase;

    protected User $masyarakat;
    protected User $admin;
    protected User $verifikator;
    protected User $pimpinan;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        // Nonaktifkan pengiriman WA jaringan eksternal selama pengujian otomatis
        config(['services.whatsapp.driver' => 'log']);

        // Jalankan Seeder resmi (4 Role + 8 Kategori Tipikor)
        $this->seed(DatabaseSeeder::class);
        Cache::flush();

        $this->masyarakat = User::where('email', 'warga@example.com')->firstOrFail();
        $this->masyarakat->update([
            'nik' => '7571010101010001',
            'phone' => '081234567890',
        ]);

        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->verifikator = User::where('email', 'timkhusus@example.com')->firstOrFail();
        $this->pimpinan = User::where('email', 'pimpinan@example.com')->firstOrFail();

        $this->category = Category::firstOrFail();
    }

    // =========================================================================
    // A. AKTOR MASYARAKAT / PELAPOR (11 SKENARIO)
    // =========================================================================

    public function test_01_registrasi_akun_baru_valid(): void
    {
        $response = $this->post('/register', [
            'name' => 'Warga Gorontalo Baru',
            'nik' => '7571020202020002',
            'phone' => '081299887766',
            'email' => 'warga.baru@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', [
            'name' => 'Warga Gorontalo Baru',
            'nik' => '7571020202020002',
            'phone' => '081299887766',
            'email' => 'warga.baru@example.com',
        ]);

        $user = User::where('email', 'warga.baru@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('masyarakat'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_02_registrasi_tidak_valid_email_terdaftar_atau_nik_kurang_16_digit(): void
    {
        // Kasus A: Email sudah terdaftar
        $respDuplicateEmail = $this->from('/register')->post('/register', [
            'name' => 'User Duplikat',
            'nik' => '7571030303030003',
            'phone' => '081234567891',
            'email' => $this->masyarakat->email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $respDuplicateEmail->assertRedirect('/register');
        $respDuplicateEmail->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['nik' => '7571030303030003']);

        // Kasus B: NIK kurang dari 16 digit
        $respShortNik = $this->from('/register')->post('/register', [
            'name' => 'User NIK Pendek',
            'nik' => '75710303',
            'phone' => '081234567892',
            'email' => 'nik.pendek@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $respShortNik->assertRedirect('/register');
        $respShortNik->assertSessionHasErrors('nik');
        $this->assertDatabaseMissing('users', ['email' => 'nik.pendek@example.com']);
    }

    public function test_03_login_valid_masyarakat_masuk_dashboard_pengaduan(): void
    {
        $response = $this->post('/login', [
            'email' => $this->masyarakat->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($this->masyarakat);
        $response->assertRedirect('/dashboard');

        $dashboard = $this->actingAs($this->masyarakat)->get('/dashboard');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Dashboard Pengaduan');
    }

    public function test_04_login_tidak_valid_password_salah(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => $this->masyarakat->email,
            'password' => 'password_salah_123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_05_buat_laporan_lengkap_5w1h_dengan_bukti(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->image('bukti_transaksi.jpg', 600, 400);

        $step1 = $this->actingAs($this->masyarakat)->post('/lapor/step-1', [
            'category_id' => $this->category->id,
            'what' => 'Dugaan pemotongan dana bantuan operasional secara sepihak oleh oknum',
            'who' => 'Oknum bendahara dan kepala unit pelaksana teknis',
            'where_location' => 'Kantor Dinas Pendidikan Kota Gorontalo',
            'when_time' => 'Senin, 10 November 2026 pukul 10:00 WITA',
            'why' => 'Diduga untuk keuntungan pribadi dengan dalih biaya administrasi',
            'how' => 'Meminta setoran tunai 10 persen dari setiap penerima bantuan tanpa kuitansi resmi',
            'attachments' => [$file],
        ]);

        $step1->assertRedirect(route('complaint.public.step2.create'));

        $step2 = $this->actingAs($this->masyarakat)->post('/lapor/step-2');
        $step2->assertRedirect();

        $complaint = Complaint::where('user_id', $this->masyarakat->id)->latest('id')->first();
        $this->assertNotNull($complaint);
        $this->assertStringStartsWith('TIKET-', $complaint->token);
        $this->assertEquals('menunggu', $complaint->status);
        $this->assertNotNull($complaint->attachment);
        Storage::disk('local')->assertExists($complaint->attachment);
    }

    public function test_06_buat_laporan_tanpa_bukti_pendukung_opsional(): void
    {
        Storage::fake('local');

        $step1 = $this->actingAs($this->masyarakat)->post('/lapor/step-1', [
            'category_id' => $this->category->id,
            'what' => 'Dugaan penyalahgunaan wewenang dalam proses perizinan usaha daerah',
            'who' => 'Oknum pejabat bidang perizinan terpadu',
            'where_location' => 'Dinas Penanaman Modal Kota Gorontalo',
            'when_time' => 'Bulan Oktober 2026 pada jam pelayanan kantor',
            'why' => 'Mempercepat penerbitan izin bagi pihak tertentu',
            'how' => 'Menerbitkan rekomendasi izin tanpa melalui tahapan survei lapangan yang wajib',
        ]);

        $step1->assertSessionHasNoErrors();
        $step1->assertRedirect(route('complaint.public.step2.create'));

        $step2 = $this->actingAs($this->masyarakat)->post('/lapor/step-2');
        $step2->assertRedirect();

        $this->assertDatabaseHas('complaints', [
            'user_id' => $this->masyarakat->id,
            'what' => 'Dugaan penyalahgunaan wewenang dalam proses perizinan usaha daerah',
            'attachment' => null,
            'status' => 'menunggu',
        ]);
    }

    public function test_07_buat_laporan_dengan_kolom_wajib_kosong(): void
    {
        $response = $this->actingAs($this->masyarakat)->from('/lapor/step-1')->post('/lapor/step-1', [
            'category_id' => '',
            'what' => '',
            'who' => '',
            'where_location' => '',
            'when_time' => '',
            'why' => '',
            'how' => '',
        ]);

        $response->assertRedirect('/lapor/step-1');
        $response->assertSessionHasErrors([
            'category_id',
            'what',
            'who',
            'where_location',
            'when_time',
            'how',
        ]);
        $this->assertDatabaseCount('complaints', 0);
    }

    public function test_08_lacak_status_tanpa_login_kode_valid_dan_identitas_pelapor_terlindungi(): void
    {
        $complaint = Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-20261209-ABCD',
            'what' => 'Dugaan manipulasi pertanggungjawaban perjalanan dinas fiktif',
            'who' => 'Oknum staf bagian keuangan dinas daerah',
            'where_location' => 'Kantor Badan Keuangan Daerah Kota Gorontalo',
            'when_time' => '15 November 2026 pada triwulan IV',
            'why' => 'Mencairkan anggaran perjalanan dinas yang tidak dilaksanakan',
            'how' => 'Membuat tiket transportasi dan kuitansi penginapan palsu untuk laporan SPJ',
            'status' => 'diproses',
        ]);

        $complaint->responses()->create([
            'user_id' => $this->admin->id,
            'content' => 'Laporan telah diterima dan diteruskan ke Verifikator.',
        ]);

        // Pastikan cek status dilakukan tanpa login (guest)
        $this->assertGuest();

        $check = $this->post('/cek-status', ['token' => $complaint->token]);
        $check->assertRedirect(route('status.show', $complaint->token));

        $show = $this->get('/status/' . $complaint->token);
        $show->assertStatus(200);
        $show->assertSee($complaint->token);
        $show->assertSee($complaint->what);
        $show->assertSee('DIPROSES');
        $show->assertSee('Laporan telah diterima dan diteruskan ke Verifikator.');

        // Pastikan identitas pribadi pelapor TIDAK tampil di halaman publik
        $show->assertDontSee($this->masyarakat->name);
        $show->assertDontSee($this->masyarakat->nik);
        $show->assertDontSee($this->masyarakat->email);
        $show->assertDontSee($this->masyarakat->phone);
    }

    public function test_09_lacak_status_dengan_kode_tidak_valid(): void
    {
        $check = $this->post('/cek-status', ['token' => 'TIKET-ACAK-TIDAK-ADA']);
        $check->assertRedirect(route('status.index'));
        $check->assertSessionHas('error');

        // Akses langsung URL detail kode tidak terdaftar menghasilkan HTTP 404
        $this->get('/status/TIKET-ACAK-TIDAK-ADA')->assertStatus(404);
    }

    public function test_10_unduh_dokumen_pdf_hasil_verifikasi(): void
    {
        $complaint = Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-20261209-PDF1',
            'what' => 'Pengadaan fiktif perlengkapan kantor tahun anggaran berjalan',
            'who' => 'Oknum pejabat pengadaan dan rekanan penyedia',
            'where_location' => 'Sekretariat Daerah Kota Gorontalo',
            'when_time' => '01 November 2026',
            'why' => 'Mark-up dan pengadaan fiktif',
            'how' => 'Barang tidak pernah diterima di gudang tetapi berita acara serah terima ditandatangani',
            'status' => 'terverifikasi',
        ]);

        $response = $this->actingAs($this->masyarakat)->get("/complaints/{$complaint->id}/pdf");
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_11_masyarakat_mencoba_akses_panel_internal_ditolak_403(): void
    {
        $this->actingAs($this->masyarakat)
            ->get('/admin/dashboard')
            ->assertStatus(403);

        $this->actingAs($this->masyarakat)
            ->get('/admin/complaints')
            ->assertStatus(403);
    }

    // =========================================================================
    // B. AKTOR ADMIN PENGELOLA PENGADUAN (8 SKENARIO)
    // =========================================================================

    public function test_12_admin_akses_dashboard_dan_statistik(): void
    {
        Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-STAT-001',
            'what' => 'Laporan uji statistik dashboard admin menunggu telaah',
            'who' => 'Oknum pejabat uji coba',
            'where_location' => 'Lokasi uji coba dinas',
            'when_time' => '05 Desember 2026',
            'why' => 'Pengujian statistik',
            'how' => 'Kronologi pengujian statistik dashboard admin lengkap minimal dua puluh karakter',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard Administrator');
        $response->assertSee('Menunggu');
        $response->assertSee('Diproses');
        $response->assertSee('Terverifikasi');
        $response->assertSee('Ditolak');
        $response->assertSee('monthlyChartCanvas');
        $response->assertSee('TIKET-STAT-001');
    }

    public function test_13_admin_verifikasi_administratif_teruskan_ke_diproses(): void
    {
        $complaint = Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-ADM-001',
            'what' => 'Laporan pengaduan dugaan suap pengurusan izin bangunan daerah',
            'who' => 'Oknum petugas pengawas lapangan',
            'where_location' => 'Dinas PUPR Kota Gorontalo',
            'when_time' => '01 Desember 2026',
            'why' => 'Meloloskan pelanggaran tata ruang',
            'how' => 'Menerima sejumlah uang tunai di luar ketentuan retribusi resmi',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/complaints/{$complaint->id}", [
            'status' => 'diproses',
            'note' => 'Dokumen administratif lengkap, diteruskan ke Verifikator.',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => 'diproses',
        ]);
        $this->assertDatabaseHas('responses', [
            'complaint_id' => $complaint->id,
            'user_id' => $this->admin->id,
            'content' => 'Dokumen administratif lengkap, diteruskan ke Verifikator.',
        ]);
    }

    public function test_14_admin_penolakan_administratif_tampil_di_cek_status(): void
    {
        $complaint = Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-ADM-TOLAK',
            'what' => 'Laporan pengaduan tidak lengkap yang perlu ditolak administratif',
            'who' => 'Pihak tidak jelas identitasnya',
            'where_location' => 'Lokasi umum Kota Gorontalo',
            'when_time' => '02 Desember 2026',
            'why' => 'Tidak relevan',
            'how' => 'Uraian tidak menggambarkan indikasi tindak pidana korupsi maupun pelanggaran',
            'status' => 'menunggu',
        ]);

        $alasan = 'Laporan tidak termasuk kewenangan tindak pidana korupsi dan uraian fakta tidak jelas.';

        $response = $this->actingAs($this->admin)->put("/admin/complaints/{$complaint->id}", [
            'status' => 'ditolak',
            'note' => $alasan,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => 'ditolak',
        ]);

        // Cek apakah alasan penolakan tampil di halaman cek status pelapor
        $statusPage = $this->get('/status/' . $complaint->token);
        $statusPage->assertStatus(200);
        $statusPage->assertSee('DITOLAK');
        $statusPage->assertSee($alasan);
    }

    public function test_15_admin_validasi_transisi_status_tidak_sah_menunggu_ke_terverifikasi(): void
    {
        $complaint = Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-TRANSISI-001',
            'what' => 'Pengujian pembatasan transisi status langsung admin ke terverifikasi',
            'who' => 'Oknum pihak terlapor uji coba',
            'where_location' => 'Kantor Pemerintah Kota Gorontalo',
            'when_time' => '03 Desember 2026',
            'why' => 'Uji validasi workflow',
            'how' => 'Admin mencoba melompati tahap verifikator langsung ke terverifikasi',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/complaints/{$complaint->id}", [
            'status' => 'terverifikasi',
            'note' => 'Mencoba bypass langsung ke terverifikasi.',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => 'menunggu',
        ]);
    }

    public function test_16_admin_crud_data_master_kategori_tpk(): void
    {
        // 1. Validasi gagal jika nama kosong
        $invalid = $this->actingAs($this->admin)->post('/admin/categories', ['name' => '']);
        $invalid->assertSessionHasErrors('name');

        // 2. Create kategori
        $create = $this->actingAs($this->admin)->post('/admin/categories', [
            'name' => 'Penyalahgunaan Dana Desa',
        ]);
        $create->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Penyalahgunaan Dana Desa']);

        $category = Category::where('name', 'Penyalahgunaan Dana Desa')->firstOrFail();

        // 3. Update kategori
        $update = $this->actingAs($this->admin)->put("/admin/categories/{$category->id}", [
            'name' => 'Penyalahgunaan Dana Kelurahan',
        ]);
        $update->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Penyalahgunaan Dana Kelurahan']);

        // 4. Delete kategori
        $delete = $this->actingAs($this->admin)->delete("/admin/categories/{$category->id}");
        $delete->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_17_admin_crud_data_master_pengguna_internal(): void
    {
        // 1. Create akun verifikator & pimpinan
        $createVerif = $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Verifikator Internal Baru',
            'email' => 'verif.internal@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'verifikator',
        ]);
        $createVerif->assertSessionHasNoErrors();

        $newUser = User::where('email', 'verif.internal@example.com')->firstOrFail();
        $this->assertDatabaseHas('model_has_roles', [
            'model_id' => $newUser->id,
            'model_type' => User::class,
        ]);
        $this->assertTrue($newUser->hasRole('verifikator'));

        // 2. Validasi gagal jika email duplikat
        $duplicate = $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Pimpinan Duplikat',
            'email' => 'verif.internal@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'pimpinan',
        ]);
        $duplicate->assertSessionHasErrors('email');

        // 3. Update user & ubah role menjadi pimpinan
        $update = $this->actingAs($this->admin)->put("/admin/users/{$newUser->id}", [
            'name' => 'Pimpinan Internal Updated',
            'email' => 'verif.internal@example.com',
            'role' => 'pimpinan',
        ]);
        $update->assertSessionHasNoErrors();
        $newUser->refresh();
        $this->assertEquals('Pimpinan Internal Updated', $newUser->name);
        $this->assertTrue($newUser->hasRole('pimpinan'));

        // 4. Delete user
        $delete = $this->actingAs($this->admin)->delete("/admin/users/{$newUser->id}");
        $delete->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['id' => $newUser->id]);
    }

    public function test_18_admin_crud_konten_berita_publik(): void
    {
        Storage::fake('public');

        // 1. Validasi gagal jika unggah selain gambar (misalnya PDF)
        $nonImage = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $invalid = $this->actingAs($this->admin)->post('/admin/news', [
            'title' => 'Berita File Salah',
            'content' => 'Konten berita uji coba.',
            'image' => $nonImage,
        ]);
        $invalid->assertSessionHasErrors('image');

        // 2. Create berita dengan gambar
        $image = UploadedFile::fake()->image('berita_sosialisasi.jpg', 800, 600);
        $create = $this->actingAs($this->admin)->post('/admin/news', [
            'title' => 'Sosialisasi Antikorupsi Inspektorat 2026',
            'content' => 'Inspektorat Daerah Kota Gorontalo menggelar sosialisasi pencegahan korupsi.',
            'image' => $image,
        ]);
        $create->assertSessionHasNoErrors();
        $this->assertDatabaseHas('news', ['title' => 'Sosialisasi Antikorupsi Inspektorat 2026']);

        $newsItem = News::where('title', 'Sosialisasi Antikorupsi Inspektorat 2026')->firstOrFail();

        // Verifikasi tampil dinamis di Landing Page
        Cache::flush();
        $landing = $this->get('/');
        $landing->assertStatus(200);
        $landing->assertSee('Sosialisasi Antikorupsi Inspektorat 2026');

        // 3. Update berita
        $update = $this->actingAs($this->admin)->put("/admin/news/{$newsItem->id}", [
            'title' => 'Sosialisasi Antikorupsi Inspektorat 2026 (Diperbarui)',
            'content' => 'Konten berita telah diperbarui.',
        ]);
        $update->assertSessionHasNoErrors();
        $this->assertDatabaseHas('news', [
            'id' => $newsItem->id,
            'title' => 'Sosialisasi Antikorupsi Inspektorat 2026 (Diperbarui)',
        ]);

        // 4. Delete berita
        $delete = $this->actingAs($this->admin)->delete("/admin/news/{$newsItem->id}");
        $delete->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('news', ['id' => $newsItem->id]);
    }

    public function test_19_admin_crud_konten_galeri_dokumentasi(): void
    {
        Storage::fake('public');

        // 1. Create galeri foto
        $image = UploadedFile::fake()->image('rapat_apip.jpg', 800, 600);
        $create = $this->actingAs($this->admin)->post('/admin/galleries', [
            'title' => 'Rapat Koordinasi Pengawasan APIP',
            'description' => 'Dokumentasi kegiatan rapat koordinasi pengawasan berkala.',
            'image' => $image,
        ]);
        $create->assertSessionHasNoErrors();
        $this->assertDatabaseHas('galleries', ['title' => 'Rapat Koordinasi Pengawasan APIP']);

        $gallery = Gallery::where('title', 'Rapat Koordinasi Pengawasan APIP')->firstOrFail();
        Storage::disk('public')->assertExists($gallery->image_path);

        // Cek tampil di Landing Page Galeri Foto
        Cache::flush();
        $landing = $this->get('/');
        $landing->assertStatus(200);
        $landing->assertSee('Rapat Koordinasi Pengawasan APIP');

        // 2. Update galeri
        $update = $this->actingAs($this->admin)->put("/admin/galleries/{$gallery->id}", [
            'title' => 'Rapat Koordinasi Pengawasan APIP (Revisi)',
            'description' => 'Deskripsi dokumentasi diperbarui.',
        ]);
        $update->assertSessionHasNoErrors();
        $this->assertDatabaseHas('galleries', [
            'id' => $gallery->id,
            'title' => 'Rapat Koordinasi Pengawasan APIP (Revisi)',
        ]);

        // 3. Delete galeri
        $delete = $this->actingAs($this->admin)->delete("/admin/galleries/{$gallery->id}");
        $delete->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('galleries', ['id' => $gallery->id]);
    }

    // =========================================================================
    // C. AKTOR ADMIN VERIFIKATOR (5 SKENARIO)
    // =========================================================================

    public function test_20_verifikator_akses_laporan_terusan_admin_dan_catatan_administratif(): void
    {
        $complaint = Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-VERIF-LIST',
            'what' => 'Dugaan penggelembungan harga pengadaan alat tulis kantor',
            'who' => 'Pejabat pembuat komitmen dinas',
            'where_location' => 'Dinas Sosial Kota Gorontalo',
            'when_time' => '04 Desember 2026',
            'why' => 'Selisih harga jauh di atas standar harga satuan daerah',
            'how' => 'Menyusun HPS melebihi harga pasar wajar dan memenangkan rekanan terafiliasi',
            'status' => 'diproses',
        ]);

        $complaint->responses()->create([
            'user_id' => $this->admin->id,
            'content' => 'Catatan Admin: Berkas 5W+1H terverifikasi lengkap, mohon telaah substansi.',
        ]);

        $index = $this->actingAs($this->verifikator)->get('/admin/complaints?status=diproses');
        $index->assertStatus(200);
        $index->assertSee('TIKET-VERIF-LIST');

        $detail = $this->actingAs($this->verifikator)->get("/admin/complaints/{$complaint->id}");
        $detail->assertStatus(200);
        $detail->assertSee('Catatan Admin: Berkas 5W+1H terverifikasi lengkap, mohon telaah substansi.');
    }

    public function test_21_verifikator_verifikasi_substansi_lolos_ke_terverifikasi(): void
    {
        $complaint = Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-VERIF-LOLOS',
            'what' => 'Indikasi proyek jalan lingkungan tidak sesuai spesifikasi ketebalan aspal',
            'who' => 'Kontraktor pelaksana dan pengawas lapangan',
            'where_location' => 'Kecamatan Kota Selatan Kota Gorontalo',
            'when_time' => '05 Desember 2026',
            'why' => 'Mengurangi volume material untuk keuntungan pribadi',
            'how' => 'Pekerjaan dilakukan di luar pengawasan konsultan supervisi',
            'status' => 'diproses',
        ]);

        $catatanKajian = 'Kajian substansi 5W+1H memenuhi unsur bukti awal yang kuat dan lolos verifikasi.';

        $response = $this->actingAs($this->verifikator)->put("/admin/complaints/{$complaint->id}", [
            'status' => 'terverifikasi',
            'note' => $catatanKajian,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => 'terverifikasi',
        ]);
        $this->assertDatabaseHas('responses', [
            'complaint_id' => $complaint->id,
            'user_id' => $this->verifikator->id,
            'content' => $catatanKajian,
        ]);

        // Fitur/tombol PDF aktif setelah Terverifikasi
        $detail = $this->actingAs($this->verifikator)->get("/admin/complaints/{$complaint->id}");
        $detail->assertStatus(200);
        $detail->assertSee('Unduh');

        $pdf = $this->actingAs($this->verifikator)->get("/complaints/{$complaint->id}/pdf");
        $pdf->assertStatus(200);
        $pdf->assertHeader('content-type', 'application/pdf');
    }

    public function test_22_verifikator_penolakan_substansi_tampil_di_linimasa_pelapor(): void
    {
        $complaint = Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-VERIF-TOLAK',
            'what' => 'Dugaan ketidaksesuaian pembagian jadwal piket pegawai',
            'who' => 'Kepala subbagian kepegawaian',
            'where_location' => 'Kantor Kecamatan Kota Barat',
            'when_time' => '06 Desember 2026',
            'why' => 'Masalah internal manajemen jadwal',
            'how' => 'Pengaturan jadwal piket dianggap tidak adil namun tanpa indikasi korupsi',
            'status' => 'diproses',
        ]);

        $alasan = 'Hasil telaah substansi menunjukkan tidak terdapat unsur tindak pidana korupsi ataupun kerugian keuangan negara.';

        $response = $this->actingAs($this->verifikator)->put("/admin/complaints/{$complaint->id}", [
            'status' => 'ditolak',
            'note' => $alasan,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => 'ditolak',
        ]);

        $statusPage = $this->get('/status/' . $complaint->token);
        $statusPage->assertStatus(200);
        $statusPage->assertSee('DITOLAK');
        $statusPage->assertSee($alasan);
    }

    public function test_23_verifikator_validasi_status_tujuan_kosong(): void
    {
        $complaint = Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-VERIF-KOSONG',
            'what' => 'Uji validasi form verifikasi ketika status tujuan tidak dipilih',
            'who' => 'Pihak terkait dalam pengujian',
            'where_location' => 'Lokasi pengujian Kota Gorontalo',
            'when_time' => '07 Desember 2026',
            'why' => 'Pengujian validasi input status',
            'how' => 'Mengirim payload pembaruan status dengan field status bernilai kosong',
            'status' => 'diproses',
        ]);

        $response = $this->actingAs($this->verifikator)->put("/admin/complaints/{$complaint->id}", [
            'status' => '',
            'note' => 'Catatan tanpa status tujuan.',
        ]);

        $response->assertSessionHasErrors('status');
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => 'diproses',
        ]);
    }

    public function test_24_verifikator_dibatasi_memverifikasi_laporan_belum_diteruskan_menunggu(): void
    {
        $complaint = Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-VERIF-WAIT',
            'what' => 'Laporan masih berstatus menunggu dan belum diteruskan oleh admin',
            'who' => 'Pihak terkait dalam pengujian',
            'where_location' => 'Lokasi pengujian Kota Gorontalo',
            'when_time' => '08 Desember 2026',
            'why' => 'Pengujian pembatasan akses verifikator',
            'how' => 'Verifikator mencoba langsung memverifikasi laporan yang belum diproses admin',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->verifikator)->put("/admin/complaints/{$complaint->id}", [
            'status' => 'terverifikasi',
            'note' => 'Mencoba memverifikasi sebelum diteruskan admin.',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => 'menunggu',
        ]);
    }

    // =========================================================================
    // D. AKTOR PIMPINAN / READ-ONLY (2 SKENARIO)
    // =========================================================================

    public function test_25_pimpinan_akses_dashboard_monitoring_dan_seluruh_laporan(): void
    {
        $statuses = ['menunggu', 'diproses', 'terverifikasi', 'ditolak'];
        $sampleComplaint = null;

        foreach ($statuses as $idx => $st) {
            $c = Complaint::create([
                'user_id' => $this->masyarakat->id,
                'category_id' => $this->category->id,
                'token' => "TIKET-PIM-00{$idx}",
                'what' => "Laporan monitoring pimpinan dengan status {$st} lengkap",
                'who' => 'Oknum pejabat unit kerja terkait',
                'where_location' => 'Pemerintah Kota Gorontalo',
                'when_time' => '09 Desember 2026',
                'why' => 'Pengujian monitoring pimpinan',
                'how' => 'Kronologi laporan untuk dipantau pimpinan dalam mode pengawasan read-only',
                'status' => $st,
            ]);
            if ($idx === 0) {
                $sampleComplaint = $c;
                $sampleComplaint->responses()->create([
                    'user_id' => $this->admin->id,
                    'content' => 'Riwayat tanggapan admin untuk pantauan pimpinan.',
                ]);
            }
        }

        // Dashboard monitoring pimpinan
        $dash = $this->actingAs($this->pimpinan)->get('/admin/dashboard');
        $dash->assertStatus(200);
        $dash->assertSee('Dashboard Eksekutif Pimpinan');

        // Daftar laporan dari semua status
        $list = $this->actingAs($this->pimpinan)->get('/admin/complaints');
        $list->assertStatus(200);
        foreach ($statuses as $idx => $st) {
            $list->assertSee("TIKET-PIM-00{$idx}");
        }

        // Detail laporan lengkap beserta 5W+1H dan riwayat tanggapan
        $detail = $this->actingAs($this->pimpinan)->get("/admin/complaints/{$sampleComplaint->id}");
        $detail->assertStatus(200);
        $detail->assertSee($sampleComplaint->what);
        $detail->assertSee('Riwayat tanggapan admin untuk pantauan pimpinan.');
    }

    public function test_26_pimpinan_dibatasi_hak_akses_read_only_ditolak_403(): void
    {
        $complaint = Complaint::create([
            'user_id' => $this->masyarakat->id,
            'category_id' => $this->category->id,
            'token' => 'TIKET-PIM-RO',
            'what' => 'Pengujian pembatasan read-only pada akun pimpinan inspektorat',
            'who' => 'Pihak terlapor uji coba',
            'where_location' => 'Pemerintah Kota Gorontalo',
            'when_time' => '09 Desember 2026',
            'why' => 'Pengujian proteksi role pimpinan',
            'how' => 'Pimpinan mencoba melakukan mutasi status, penghapusan, dan akses master data',
            'status' => 'menunggu',
        ]);

        // 1. Mencoba ubah status laporan -> 403
        $this->actingAs($this->pimpinan)
            ->put("/admin/complaints/{$complaint->id}", ['status' => 'diproses'])
            ->assertStatus(403);

        // 2. Mencoba hapus pengaduan -> 403
        $this->actingAs($this->pimpinan)
            ->delete("/admin/complaints/{$complaint->id}")
            ->assertStatus(403);

        // 3. Mencoba akses menu kelola data master -> 403
        $this->actingAs($this->pimpinan)->get('/admin/users')->assertStatus(403);
        $this->actingAs($this->pimpinan)->get('/admin/categories')->assertStatus(403);
        $this->actingAs($this->pimpinan)->get('/admin/news')->assertStatus(403);
        $this->actingAs($this->pimpinan)->get('/admin/galleries')->assertStatus(403);
    }
}

