# Desain API dan database

Ringkasan untuk dilihat cepat. Kontrak lengkapnya ada di [openapi.yaml](openapi.yaml) dan bisa dicoba di Swagger. Contoh kodenya ada di [SPESIFIKASI-BACKEND-rona.md](SPESIFIKASI-BACKEND-rona.md).

## Daftar endpoint

Semua diawali `/api/v1`.

| Method | Path | Token | Isian | Berhasil |
|---|---|---|---|---|
| POST | `/auth/daftar` | – | `nama_panggilan`, `email`, `password` | 201, `token` dan `user` |
| POST | `/auth/masuk` | – | `email`, `password` | 200, `token` dan `user` |
| POST | `/auth/lupa-sandi` | – | `email` | 200, `message` |
| POST | `/auth/keluar` | Ya | – | 204 |
| GET | `/profil` | Ya | – | 200, `user` tanpa pembungkus |
| PATCH | `/profil` | Ya | `nama_panggilan` dan/atau `email` | 200, `user` tanpa pembungkus |
| DELETE | `/profil` | Ya | `password` | 204 |
| GET | `/konten` (tahap 2) | – | – | 200, atau 304 kalau belum berubah |

Halaman web: `GET /reset-sandi/{token}`, `POST /reset-sandi`, dan `GET /reset-sandi-berhasil`.

## Swagger

Buka `http://localhost:8081` setelah `docker compose up -d`.

1. Jalankan `POST /auth/daftar` dengan data contoh, lalu salin `token`.
2. Tekan **Authorize** dan tempel token itu.
3. Coba endpoint lain dengan **Try it out**.

Kalau API berjalan di komputer lain, ganti kolom `alamat` di bagian atas. Setelah `openapi.yaml` diubah, cukup muat ulang halamannya.

## Aturan bentuk

| Hal | Aturan | Contoh |
|---|---|---|
| Path | Bahasa Indonesia, huruf kecil, tanda hubung | `/auth/lupa-sandi` |
| Nama kolom | `snake_case`, sama di JSON dan database | `nama_panggilan` |
| Kata teknis | Tetap `email`, `password`, dan `token` | |
| Pilihan tetap | Huruf besar | `LAKI_LAKI`, `RAWAT_DIRI` |
| Nilai kosong | `null`, kolomnya tetap dikirim | `"artikel_id": null` |
| Ya atau tidak | Boolean, bukan 0 atau 1 | `"fakta": false` |
| ID konten | Teks yang tidak berubah | `mitos-1` |

## Validasi

| Kolom | Aturan |
|---|---|
| `nama_panggilan` | Wajib, maksimal 50 karakter |
| `email` | Wajib, format benar, unik, diubah ke huruf kecil sebelum diperiksa |
| `password` | Wajib, 8–72 karakter |

## Kesalahan

| Kode | Arti | Isi |
|---|---|---|
| 401 | Login salah atau token tidak berlaku | `message` |
| 422 | Isian tidak valid | `message` dan `errors` per kolom |
| 429 | Terlalu banyak percobaan | `message` |
| 500 | Kesalahan server | `message` umum, tanpa detail teknis |

Contoh pesan:

| Keadaan | Pesan |
|---|---|
| Login salah | Email atau kata sandi salah. |
| Email sudah dipakai | Email ini sudah terdaftar. |
| Kata sandi pendek | Kata sandi minimal 8 karakter. |
| Lupa sandi | Kalau email ini terdaftar, tautan pemulihan sudah dikirim. |

## Batas percobaan per menit

| Endpoint | Per email | Per IP |
|---|---|---|
| Daftar | – | 20 |
| Masuk | 5 (gabungan email dan IP) | 60 |
| Lupa sandi | 3 | 20 |
| Konten | – | 60 |

Hapus akun dibatasi 5 per menit untuk setiap pengguna.

## Database

```mermaid
erDiagram
    users ||--o{ personal_access_tokens : "punya"
    users |o--o| password_reset_tokens : "lewat email"
    artikel |o--o| artikel : "pasangan panduan"
    artikel |o--o{ kartu_mitos : "dibaca lanjut"
    artikel |o--o{ soal_kuis : "dibaca lanjut"
    artikel |o--o{ istilah : "dibaca lanjut"
    sumber ||--o{ kartu_mitos : "mendasari"
    sumber ||--o{ soal_kuis : "mendasari"
    soal_kuis ||--|{ pilihan_kuis : "punya"
    users {
        bigint id PK
        varchar nama_panggilan
        varchar email UK
        varchar password "hash"
    }
    personal_access_tokens {
        bigint id PK
        bigint tokenable_id "id user"
        varchar token "hash"
        timestamp expires_at
    }
    password_reset_tokens {
        varchar email PK
        varchar token "hash"
        timestamp created_at
    }
    artikel {
        varchar id PK
        varchar judul
        enum kategori "EDUKASI, RAWAT_DIRI"
        enum target "SEMUA, LAKI_LAKI, PEREMPUAN"
        int durasi_menit "boleh kosong"
        longtext isi
        text sumber
        varchar jalur_id "boleh kosong, tanpa FK"
        varchar terkait_id FK "boleh kosong"
    }
    sumber {
        varchar id PK
        text sitasi
        varchar url
        varchar disahkan_oleh "kosong = draf"
    }
    kartu_mitos {
        varchar id PK
        int urutan
        text pernyataan
        boolean fakta
        text penjelasan
        varchar sumber_id FK
        varchar artikel_id FK "boleh kosong"
    }
    soal_kuis {
        varchar id PK
        int urutan
        text pertanyaan
        text penjelasan
        varchar sumber_id FK
        varchar artikel_id FK "boleh kosong"
    }
    pilihan_kuis {
        varchar id PK
        varchar soal_id FK
        int urutan
        text teks
        boolean benar "satu per soal"
    }
    istilah {
        varchar id PK
        varchar nama
        text penjelasan
        varchar artikel_id FK "boleh kosong"
    }
```

- Tiga tabel pertama dibuat di tahap 1. Sisanya di tahap 2, dan kolomnya sama dengan Room di HP.
- `password_reset_tokens` tidak punya foreign key. Hubungannya hanya lewat alamat email.
- `jalur_id` tidak punya foreign key karena tabel `jalur` hanya ada di HP.
- Tidak ada tabel usia, jawaban, hasil cek, riwayat, atau pengingat.

## Halaman reset kata sandi

Satu formulir sederhana yang nyaman dibuka di HP: email, kata sandi baru, ulangi kata sandi, dan tombol "Simpan". Warnanya mengikuti aplikasi: tombol `#1F5A48`, latar `#F9FAF7`, dan teks `#172D27`. Halaman dan emailnya cukup menyebut "rona.", tanpa menjelaskan isi aplikasi.
