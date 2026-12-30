# Arsitektur backend

REST API satu aplikasi Laravel. Tidak ada microservice, karena fiturnya sedikit dan timnya kecil.

## Teknologi

| Bagian | Pilihan | Alasan |
|---|---|---|
| Framework | Laravel 13, PHP 8.4 | Banyak contoh |
| Menjalankan | Docker Compose | Laptop dan home server memakai susunan yang sama |
| Web server | Nginx dan PHP-FPM di image `serversideup/php` | Satu container, tidak berjalan sebagai root |
| Dokumentasi API | Swagger UI dan `docs/openapi.yaml` | Bisa dicoba dari browser, tanpa package tambahan di Laravel |
| Login | Laravel Sanctum, token Bearer | Cukup untuk aplikasi mobile |
| Database | MySQL 8.4 | Umum dan mudah dicadangkan |
| Email | SMTP, Mailpit saat pengembangan | Hanya untuk reset kata sandi |
| Antrean | Driver `database` | Tidak perlu Redis |
| Pengujian | PHPUnit bawaan Laravel | Tidak perlu alat tambahan |

## Gambaran besar

```mermaid
flowchart LR
    subgraph HP["HP pengguna"]
        App["Aplikasi rona."]
        Room[("Room: aturan, konten, pengingat")]
        Memori["Memori: usia, jawaban, hasil cek"]
        App --- Room
        App --- Memori
    end
    subgraph Server
        API["Laravel /api/v1"]
        Web["Halaman reset sandi"]
        DB[("MySQL: akun, token, konten")]
        API --- DB
        Web --- DB
    end
    App -->|HTTPS + token| API
    API -->|SMTP| Email["Email pengguna"]
    Email -->|tautan| Web
```

Isi kotak Memori tidak pernah meninggalkan HP.

## Container

| Container | Laptop | Home server | Tugas |
|---|---|---|---|
| `api` | Ya | Ya | Nginx, PHP, dan Laravel |
| `db` | Ya | Ya | MySQL, tidak membuka port |
| `swagger` | Ya | Ya, hanya dari server | Dokumentasi API |
| `email` | Ya | – | Mailpit, menangkap email percobaan |
| `antrean` | – | Ya | Mengirim email |
| `penjadwal` | – | Ya | Menghapus token kedaluwarsa setiap hari |
| `tunnel` | – | Opsional | Cloudflare Tunnel untuk HTTPS |

Data disimpan di volume `data-db` dan `data-storage`, jadi tetap ada saat container diganti.

## Alur satu permintaan

**Route → batas percobaan → cek token → Controller (validasi) → Model → Resource → JSON**

- **Route** hanya memetakan path ke controller.
- **Controller** memvalidasi isian dan menjalankan satu tugas. Kalau logikanya mulai dipakai di dua tempat, pindahkan ke `app/Services`.
- **Model** mengurus database.
- **Resource** menentukan kolom yang boleh keluar. Model tidak dikembalikan langsung.

Jangan menambah lapisan repository di Laravel. Eloquent sudah cukup untuk ukuran proyek ini.

## Struktur folder

```text
rona-api/
├── Dockerfile, compose.yaml, compose.prod.yaml
├── docs/                                   dokumen tim dan openapi.yaml (isi Swagger)
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/
│   │   │   │   ├── AkunController.php      daftar, masuk, lupa sandi, keluar
│   │   │   │   ├── ProfilController.php    lihat, ubah, hapus
│   │   │   │   └── KontenController.php    tahap 2
│   │   │   └── ResetSandiController.php    halaman web
│   │   └── Resources/UserResource.php
│   ├── Models/User.php
│   ├── Notifications/AturUlangSandi.php    email reset
│   └── Providers/AppServiceProvider.php    batas percobaan, alamat tautan
├── bootstrap/app.php                       kesalahan API selalu JSON
├── config/sanctum.php                      masa berlaku token
├── database/
│   ├── migrations/
│   ├── seeders/KontenSeeder.php            tahap 2
│   └── data/konten.json                    tahap 2, isi konten
├── lang/id/validation.php                  pesan bahasa Indonesia
├── resources/views/sandi/                  reset.blade.php, berhasil.blade.php
├── routes/                                 api.php, web.php, console.php
└── tests/Feature/                          satu file per kelompok endpoint
```

## Reset kata sandi

```mermaid
sequenceDiagram
    actor R as Remaja
    participant A as Aplikasi
    participant S as Laravel
    participant E as Email
    R->>A: Isi email, tekan Kirim tautan
    A->>S: POST /auth/lupa-sandi
    S-->>A: 200, pesan selalu sama
    opt Email terdaftar
        S->>E: Kirim tautan, berlaku 60 menit
        R->>E: Buka tautan
        E->>S: GET /reset-sandi/{token}
        R->>S: Kirim kata sandi baru
        S->>S: Simpan hash, hapus semua token
        S-->>R: Halaman berhasil
    end
    R->>A: Masuk dengan kata sandi baru
```

## Lingkungan

| | Laptop | Home server |
|---|---|---|
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | `true` | `false` |
| `APP_URL` | `http://localhost:8000` | `https://<domain>` |
| API dari Android | `http://10.0.2.2:8000/api/v1/` dari emulator | `https://<domain>/api/v1/` |
| Email | Mailpit (`MAIL_HOST=email`) | SMTP sungguhan |
| `QUEUE_CONNECTION` | `sync` | `database` |

Langkah lengkapnya ada di [Docker.md](Docker.md).
