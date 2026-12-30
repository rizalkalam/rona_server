# Spesifikasi backend rona.

30 Desember 2026 · kalma

Dokumen ini untuk anggota tim yang mengerjakan backend. Isinya cukup untuk mulai tanpa membaca dokumen lain.

**rona.** adalah aplikasi Android (Kotlin) yang membantu remaja 10–19 tahun mengecek keluhan kesehatan reproduksi secara privat. Cek risiko, pengingat, dan bacaan berjalan di HP. Backend hanya mengurus akun, lalu pembaruan konten edukasi.

## 1. Ruang lingkup

| Tahap | Dikerjakan | Status |
|---|---|---|
| 1 | Daftar, masuk, lupa sandi, keluar, lihat dan ubah profil, hapus akun | Wajib |
| 2 | Satu endpoint untuk memperbarui artikel, mitos atau fakta, kuis, dan kamus | Setelah tahap 1 selesai dan tersambung |

### Jangan disimpan di server

Data ini menyangkut kesehatan seksual anak dan remaja. Tim memutuskan semuanya tetap di HP:

- Usia, jenis kelamin, jawaban, dan hasil cek risiko
- Riwayat cek risiko
- Pengingat
- Skor kuis
- Artikel apa yang dibaca pengguna

Jangan membuat tabel atau endpoint untuk data di atas. Ringkasan backend tanggal 21 Desember masih memuat sistem pakar, `sesi_cek`, `jawaban`, dan `pengingat` di server. **Bagian itu sudah tidak berlaku.**

Chatbot, dasbor admin, dan push notification juga belum dikerjakan.

## 2. Teknologi

| Bagian | Pilihan |
|---|---|
| Framework | Laravel 13 dan PHP 8.4 |
| Login | Laravel Sanctum, token Bearer |
| Database | MySQL 8.4 |
| Menjalankan | Docker Compose, di laptop maupun home server |
| Dokumentasi API | Swagger UI yang membaca `docs/openapi.yaml` |
| Email | SMTP. Di laptop, email ditangkap Mailpit |
| Format | JSON, semua endpoint diawali `/api/v1` |

Langkah membuat proyek, menjalankannya, dan memindahkannya ke home server ada di [Docker.md](Docker.md). File Docker-nya ada di folder utama repository.

`docs/openapi.yaml` adalah kontrak API yang bisa dicoba langsung di Swagger. Setiap perubahan endpoint harus mengubah file itu juga.

## 3. Database tahap 1

**`users`**: ubah migrasi bawaan, `name` menjadi `nama_panggilan`.

| Kolom | Tipe | Catatan |
|---|---|---|
| `id` | bigint, PK | |
| `nama_panggilan` | varchar(50) | Tampil di Beranda, bukan nama asli |
| `email` | varchar(255), unik | Selalu disimpan huruf kecil |
| `password` | varchar(255) | Di-hash oleh Laravel lewat cast `hashed` |
| `created_at`, `updated_at` | timestamp | |

Kolom bawaan `email_verified_at` dan `remember_token` boleh dibiarkan. Jangan menambah tanggal lahir, usia, jenis kelamin, atau nomor HP.

**`password_reset_tokens`** dan **`personal_access_tokens`** memakai migrasi bawaan Laravel dan Sanctum.

Di `app/Models/User.php`, tambahkan trait `HasApiTokens` dan ganti `name` menjadi `nama_panggilan` di daftar fillable. Lakukan juga di `UserFactory`.

## 4. Endpoint tahap 1

| Method | Path | Token | Layar Figma |
|---|---|---|---|
| POST | `/auth/daftar` | – | 02 |
| POST | `/auth/masuk` | – | 01 |
| POST | `/auth/lupa-sandi` | – | 36, 37 |
| POST | `/auth/keluar` | Ya | 24 |
| GET | `/profil` | Ya | 08 |
| PATCH | `/profil` | Ya | 23 |
| DELETE | `/profil` | Ya | Belum ada (usulan) |

Header untuk semua permintaan: `Accept: application/json`. Endpoint yang butuh token juga memakai `Authorization: Bearer <token>`.

### POST /auth/daftar

```json
{ "nama_panggilan": "Ais", "email": "ais@example.com", "password": "rahasia123" }
```

Aturan: nama wajib dan maksimal 50 karakter, email valid dan belum terdaftar, kata sandi 8–72 karakter.

Jawaban `201`. Pengguna langsung masuk:

```json
{
  "token": "1|AbCdEf...",
  "user": { "id": 1, "nama_panggilan": "Ais", "email": "ais@example.com" }
}
```

### POST /auth/masuk

```json
{ "email": "ais@example.com", "password": "rahasia123" }
```

Jawaban `200` dengan bentuk yang sama seperti daftar. Kalau salah, jawab `401` dengan pesan yang sama untuk email yang tidak ada maupun kata sandi yang keliru:

```json
{ "message": "Email atau kata sandi salah." }
```

### POST /auth/lupa-sandi

```json
{ "email": "ais@example.com" }
```

Jawaban selalu `200` dan selalu sama, terdaftar atau tidak:

```json
{ "message": "Kalau email ini terdaftar, tautan pemulihan sudah dikirim." }
```

Aplikasi belum punya layar untuk mengetik kata sandi baru, jadi **tautan di email membuka halaman web sederhana dari Laravel** (bagian 5).

### POST /auth/keluar

Menghapus token yang sedang dipakai. Jawaban `204` tanpa isi.

### GET /profil dan PATCH /profil

PATCH menerima `nama_panggilan`, `email`, atau keduanya. Keduanya menjawab `200`:

```json
{ "id": 1, "nama_panggilan": "Aisyah", "email": "ais@example.com" }
```

### DELETE /profil

Menghapus akun beserta semua tokennya. Minta kata sandi supaya tidak terhapus tanpa sengaja. Jawaban `204`.

```json
{ "password": "rahasia123" }
```

### Bentuk kesalahan

| Kode | Arti | Yang dilakukan aplikasi |
|---|---|---|
| 401 | Login salah, atau token tidak berlaku | Di layar Masuk tampilkan pesan, di layar lain kembali ke Masuk |
| 422 | Isian tidak valid | Tampilkan pesan di bawah kolomnya |
| 429 | Terlalu banyak percobaan | Minta pengguna menunggu sebentar |
| 500 | Kesalahan server | Tampilkan pesan umum dan tombol coba lagi |

Bentuk `422` mengikuti bawaan Laravel, dan nama di `errors` sama dengan nama kolom yang dikirim:

```json
{
  "message": "Email ini sudah terdaftar.",
  "errors": { "email": ["Email ini sudah terdaftar."] }
}
```

Pesan validasi harus berbahasa Indonesia. Atur `APP_LOCALE=id` dan tulis pesannya di `lang/id/validation.php`.

## 5. Potongan kode penting

**`routes/api.php`**

```php
use App\Http\Controllers\Api\AkunController;
use App\Http\Controllers\Api\KontenController;
use App\Http\Controllers\Api\ProfilController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/daftar', [AkunController::class, 'daftar'])->middleware('throttle:daftar');
    Route::post('auth/masuk', [AkunController::class, 'masuk'])->middleware('throttle:masuk');
    Route::post('auth/lupa-sandi', [AkunController::class, 'lupaSandi'])->middleware('throttle:lupa-sandi');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/keluar', [AkunController::class, 'keluar']);
        Route::get('profil', [ProfilController::class, 'lihat']);
        Route::patch('profil', [ProfilController::class, 'ubah']);
        Route::delete('profil', [ProfilController::class, 'hapus'])->middleware('throttle:5,1');
    });

    // Tahap 2
    Route::get('konten', KontenController::class)->middleware('throttle:60,1');
});
```

**`bootstrap/app.php`**, di dalam `withMiddleware`. Tanpa ini, permintaan tanpa token dan tanpa header `Accept` menghasilkan `500` "Route [login] not defined", bukan `401`:

```php
$middleware->redirectGuestsTo(fn () => null);
```

**`AkunController`**

```php
public function daftar(Request $request): JsonResponse
{
    $request->merge(['email' => strtolower((string) $request->input('email'))]);

    $data = $request->validate([
        'nama_panggilan' => ['required', 'string', 'max:50'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:8', 'max:72'],
    ]);

    return $this->sesi(User::create($data), 201);
}

public function masuk(Request $request): JsonResponse
{
    $data = $request->validate([
        'email' => ['required', 'string', 'email'],
        'password' => ['required', 'string'],
    ]);

    $user = User::where('email', strtolower($data['email']))->first();

    if (! $user || ! Hash::check($data['password'], $user->password)) {
        return response()->json(['message' => 'Email atau kata sandi salah.'], 401);
    }

    return $this->sesi($user, 200);
}

public function lupaSandi(Request $request): JsonResponse
{
    $data = $request->validate(['email' => ['required', 'string', 'email']]);

    // Hasilnya sengaja diabaikan, supaya jawaban tidak membocorkan email mana yang terdaftar.
    Password::sendResetLink(['email' => strtolower($data['email'])]);

    return response()->json([
        'message' => 'Kalau email ini terdaftar, tautan pemulihan sudah dikirim.',
    ]);
}

public function keluar(Request $request): Response
{
    $request->user()->currentAccessToken()->delete();

    return response()->noContent();
}

private function sesi(User $user, int $status): JsonResponse
{
    return response()->json([
        'token' => $user->createToken('android')->plainTextToken,
        'user' => new UserResource($user),
    ], $status);
}
```

`UserResource` hanya mengembalikan `id`, `nama_panggilan`, dan `email`. Isi `public static $wrap = null;` supaya jawabannya tidak terbungkus `data`.

**Batas percobaan**, di `AppServiceProvider::boot()`. Batas per IP dibuat longgar karena satu kelas bisa memakai Wi-Fi yang sama:

```php
$email = fn (Request $r) => Str::lower($r->string('email'));

RateLimiter::for('daftar', fn (Request $r) => Limit::perMinute(20)->by($r->ip()));
RateLimiter::for('masuk', fn (Request $r) => [
    Limit::perMinute(5)->by('masuk:'.$email($r).'|'.$r->ip()),
    Limit::perMinute(60)->by('masuk-ip:'.$r->ip()),
]);
RateLimiter::for('lupa-sandi', fn (Request $r) => [
    Limit::perMinute(3)->by('lupa:'.$email($r)),
    Limit::perMinute(20)->by('lupa-ip:'.$r->ip()),
]);
```

**Halaman ganti kata sandi**, di `routes/web.php` dan `ResetSandiController`. Nama route `password.reset` wajib ada karena dipakai email bawaan Laravel:

```php
Route::get('reset-sandi/{token}', [ResetSandiController::class, 'form'])->name('password.reset');
Route::post('reset-sandi', [ResetSandiController::class, 'simpan'])->middleware('throttle:10,1')->name('password.update');
Route::view('reset-sandi-berhasil', 'sandi.berhasil')->name('sandi.berhasil');
```

```php
public function simpan(Request $request): RedirectResponse
{
    $data = $request->validate([
        'token' => ['required'],
        'email' => ['required', 'email'],
        'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
    ]);
    $data['password_confirmation'] = $request->input('password_confirmation');

    $status = Password::reset($data, function (User $user, string $password) {
        $user->forceFill(['password' => $password])->save();
        $user->tokens()->delete(); // keluar dari semua HP
    });

    return $status === Password::PasswordReset
        ? redirect()->route('sandi.berhasil')
        : back()->withErrors(['email' => 'Tautan tidak berlaku atau sudah kedaluwarsa. Minta tautan baru dari aplikasi.']);
}
```

`form` menampilkan formulir berisi token (tersembunyi), email, kata sandi baru, dan konfirmasinya. Tautan berlaku 60 menit, sesuai bawaan Laravel.

**Email reset**, di `app/Notifications/AturUlangSandi.php`. Dikirim lewat antrean, dan isinya terenkripsi selama menunggu:

```php
namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class AturUlangSandi extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Atur ulang kata sandi')
            ->greeting('Halo!')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akunmu.')
            ->action('Atur ulang kata sandi', $url)
            ->line('Tautan ini berlaku 60 menit. Kalau kamu tidak memintanya, abaikan email ini.')
            ->salutation('rona.');
    }
}
```

Pakai di model `User`:

```php
public function sendPasswordResetNotification($token): void
{
    $this->notify(new AturUlangSandi($token));
}
```

**Alamat tautan**, di `AppServiceProvider::boot()`. Tanpa ini, tautan reset mengikuti header `Host` yang bisa dipalsukan, dan menjadi `http://` di belakang reverse proxy:

```php
URL::forceRootUrl(config('app.url'));
URL::forceScheme(parse_url(config('app.url'), PHP_URL_SCHEME));
```

**Pembersihan token kedaluwarsa**, di `routes/console.php`:

```php
Schedule::command('sanctum:prune-expired --hours=24')->daily();
```

**Masa berlaku token**, di `config/sanctum.php`. Bawaannya tidak pernah kedaluwarsa, jadi ubah menjadi 90 hari (usulan):

```php
'expiration' => 60 * 24 * 90,
```

## 6. Tahap 2: konten edukasi

Konten awal dibawa di dalam APK, jadi aplikasi tetap jalan tanpa endpoint ini. Endpoint ini hanya untuk memperbaruinya tanpa merilis aplikasi baru.

### GET /konten

Tanpa token. Semua konten dikirim sekaligus, supaya server tidak tahu artikel mana yang dibuka seseorang.

```json
{
  "sumber": [{ "id": "paladine-2018", "sitasi": "...", "url": "https://...", "disahkan_oleh": null }],
  "artikel": [{
    "id": "keputihan", "judul": "...", "kategori": "EDUKASI", "target": "PEREMPUAN",
    "durasi_menit": 3, "isi": "...", "sumber": "...", "jalur_id": "P1", "terkait_id": null
  }],
  "kartu_mitos": [{
    "id": "mitos-1", "urutan": 1, "pernyataan": "Keputihan selalu tanda penyakit.", "fakta": false,
    "penjelasan": "...", "sumber_id": "paladine-2018", "artikel_id": "keputihan"
  }],
  "soal_kuis": [{ "id": "kuis-1", "urutan": 1, "pertanyaan": "...", "penjelasan": "...", "sumber_id": "...", "artikel_id": null }],
  "pilihan_kuis": [{ "id": "kuis-1-a", "soal_id": "kuis-1", "urutan": 1, "teks": "...", "benar": true }],
  "istilah": [{ "id": "buah-zakar", "nama": "Buah zakar", "penjelasan": "...", "artikel_id": null }]
}
```

Jawaban menyertakan header `ETag`. Aplikasi mengirimnya kembali lewat `If-None-Match`, dan server menjawab `304` tanpa isi kalau belum ada perubahan:

```php
// ETag dihitung dari isi. Kalau HP sudah punya versi yang sama, jawabannya 304 tanpa isi.
$response->setEtag(md5($response->getContent()));
$response->isNotModified($request);

return $response;
```

`$response` adalah `response()->json([...])` berisi enam tabel di atas. Ubah `fakta` dan `benar` menjadi boolean sebelum dikirim, karena MySQL menyimpannya sebagai 0 dan 1.

### Tabel

Nama dan kolomnya sama dengan database Room di HP:

```php
Schema::create('sumber', function (Blueprint $t) {
    $t->string('id', 50)->primary();
    $t->text('sitasi');
    $t->string('url', 500);
    $t->string('disahkan_oleh')->nullable(); // kosong = draf
});
Schema::create('artikel', function (Blueprint $t) {
    $t->string('id', 50)->primary();
    $t->string('judul');
    $t->enum('kategori', ['EDUKASI', 'RAWAT_DIRI']);
    $t->enum('target', ['SEMUA', 'LAKI_LAKI', 'PEREMPUAN']);
    $t->unsignedSmallInteger('durasi_menit')->nullable();
    $t->longText('isi');
    $t->text('sumber');
    $t->string('jalur_id', 2)->nullable(); // L1-L4, P1-P4, S1-S2; tabel jalur hanya ada di HP
    $t->string('terkait_id', 50)->nullable();
});
Schema::table('artikel', function (Blueprint $t) {
    $t->foreign('terkait_id')->references('id')->on('artikel')->nullOnDelete();
});
Schema::create('kartu_mitos', function (Blueprint $t) {
    $t->string('id', 50)->primary();
    $t->unsignedSmallInteger('urutan');
    $t->text('pernyataan');
    $t->boolean('fakta');
    $t->text('penjelasan');
    $t->string('sumber_id', 50);
    $t->string('artikel_id', 50)->nullable();
    $t->foreign('sumber_id')->references('id')->on('sumber');
    $t->foreign('artikel_id')->references('id')->on('artikel')->nullOnDelete();
});
Schema::create('soal_kuis', function (Blueprint $t) {
    $t->string('id', 50)->primary();
    $t->unsignedSmallInteger('urutan');
    $t->text('pertanyaan');
    $t->text('penjelasan');
    $t->string('sumber_id', 50);
    $t->string('artikel_id', 50)->nullable();
    $t->foreign('sumber_id')->references('id')->on('sumber');
    $t->foreign('artikel_id')->references('id')->on('artikel')->nullOnDelete();
});
Schema::create('pilihan_kuis', function (Blueprint $t) {
    $t->string('id', 50)->primary();
    $t->string('soal_id', 50);
    $t->unsignedSmallInteger('urutan');
    $t->text('teks');
    $t->boolean('benar');
    $t->foreign('soal_id')->references('id')->on('soal_kuis')->cascadeOnDelete();
});
Schema::create('istilah', function (Blueprint $t) {
    $t->string('id', 50)->primary();
    $t->string('nama');
    $t->text('penjelasan');
    $t->string('artikel_id', 50)->nullable();
    $t->foreign('artikel_id')->references('id')->on('artikel')->nullOnDelete();
});
```

- Isi datanya lewat seeder dengan `upsert`, supaya bisa dijalankan ulang. Belum perlu halaman admin.
- `jalur_id` hanya boleh L1–L4, P1–P4, S1, S2, atau kosong.
- Untuk `RAWAT_DIRI`, `isi` memuat satu langkah per baris dan `durasi_menit` kosong.
- Setiap soal kuis punya tepat satu pilihan dengan `benar = true`.
- `disahkan_oleh` kosong berarti isinya masih draf dan belum disahkan dokter atau bidan.
- Aturan sistem pakar (RF01–RF05, R01–R27) **tidak** ikut dikirim. Isinya tetap di dalam aplikasi.

## 7. Keamanan dan privasi

1. Server publik wajib memakai HTTPS, `APP_ENV=production`, dan `APP_DEBUG=false`.
2. Jangan menulis isi permintaan, kata sandi, atau token ke log.
3. Email tidak boleh menyebut topik kesehatan reproduksi. Judul yang aman: "Atur ulang kata sandi".
4. Ganti kata sandi harus menghapus semua token lama.
5. Email reset dikirim lewat antrean di server publik (`QUEUE_CONNECTION=database`). Selain lebih cepat, waktu jawabannya tidak membocorkan email mana yang terdaftar.
6. `.env` tidak boleh masuk Git maupun image Docker.
7. Pakai data contoh saat demo, bukan email atau cerita orang sungguhan.

## 8. Sambungan ke aplikasi Android

Aplikasi memakai Retrofit di balik `AkunRepository`. Kontraknya:

```kotlin
interface AkunApi {
    @POST("auth/daftar") suspend fun daftar(@Body body: DaftarRequest): SesiResponse
    @POST("auth/masuk") suspend fun masuk(@Body body: MasukRequest): SesiResponse
    @POST("auth/lupa-sandi") suspend fun pulihkan(@Body body: PulihkanRequest): PesanResponse
    @POST("auth/keluar") suspend fun keluar(): Response<Unit>
    @GET("profil") suspend fun profil(): UserResponse
    @PATCH("profil") suspend fun ubahProfil(@Body body: UbahProfilRequest): UserResponse
}
```

Nama kolom JSON memakai `snake_case`. Kalau ada yang berubah, beri tahu tim Android sebelum digabung ke `main`.

## 9. Selesai jika

**Tahap 1**

- [ ] Daftar mengembalikan token, dan kata sandi di database sudah di-hash
- [ ] Daftar dengan `Ais@Example.com` lalu `ais@example.com` ditolak dengan `422`
- [ ] Email salah dan kata sandi salah menghasilkan jawaban yang persis sama
- [ ] Percobaan masuk keenam dalam satu menit menjawab `429`
- [ ] Lupa sandi menjawab sama untuk email terdaftar dan tidak terdaftar
- [ ] Tautan reset hanya bisa dipakai sekali, dan token lama tidak berlaku lagi
- [ ] Setelah keluar, token yang sama menjawab `401`
- [ ] Hapus akun juga menghapus semua token
- [ ] Semua endpoint di Swagger sesuai dengan jawaban API yang sebenarnya
- [ ] Aplikasi Android bisa daftar, masuk, ubah profil, dan keluar lewat server ini

**Tahap 2**

- [ ] `/konten` mengembalikan enam daftar, dengan `fakta` dan `benar` berupa boolean
- [ ] Permintaan kedua dengan `If-None-Match` menjawab `304`

Tulis poin selain Swagger dan sambungan Android sebagai feature test, lalu jalankan `docker compose exec api php artisan test`.

## 10. Yang masih perlu diputuskan tim

| Hal | Usulan | Yang memutuskan |
|---|---|---|
| Domain dan akses internet ke home server | Cloudflare Tunnel, karena tidak perlu membuka port router | kalma |
| Layanan SMTP untuk email sungguhan | Penyedia apa pun yang mendukung SMTP | Backend |
| Persetujuan orang tua untuk akun anak (Pasal 25 UU 27/2022) | Demo memakai data contoh. Konsultasikan sebelum rilis publik | Tim dan dosen |
| Tombol hapus akun di aplikasi | Tambahkan di Profil | Tim desain |
| Ubah email tanpa kata sandi | Ikuti Figma dulu, lalu minta kata sandi sebelum rilis publik | Tim |

## Rujukan

- Desain: [Figma rona.](https://www.figma.com/design/3C2bUhTPqg9YGh5aLcow9a/rona.?node-id=31-10025)
- Dokumen tim: `PRD-rona-android.md` dan `DESAIN-SISTEM-rona.md` (bagian 4 untuk ERD, bagian 7 untuk isi kuis dan jurnalnya)
- [Versi dan masa dukungan Laravel](https://laravel.com/docs/13.x/releases)
- [Laravel Sanctum](https://laravel.com/php/docs/sanctum)

Potongan kode PHP di dokumen ini sudah dicoba di Laravel 13.50 dengan Docker dan MySQL 8.4. Pengiriman lewat SMTP sungguhan, Cloudflare Tunnel, dan sambungan ke aplikasi Android belum diuji.
