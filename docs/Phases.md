# Tahap pengerjaan backend

Fase 0 sampai 4 adalah tahap 1 di spesifikasi. Fase 5 adalah tahap 2. Selesaikan berurutan, karena tim Android menunggu Fase 1.

## Fase 0: Fondasi
- [ ] Repository `rona-api` dan akses untuk tim
- [x] Proyek Laravel 13 dan file Docker, sesuai [Docker.md](Docker.md)
- [x] `docker compose up -d` menyalakan API, MySQL, Mailpit, dan Swagger
- [x] `php artisan install:api`
- [x] `users` memakai `nama_panggilan`, termasuk di model dan factory
- [x] `redirectGuestsTo` di `bootstrap/app.php`, supaya tanpa token menjawab 401
- [x] `APP_LOCALE=id` dan pesan validasi bahasa Indonesia

**Selesai jika** `GET /up` menjawab 200, Swagger terbuka, dan permintaan yang salah ke `/api/v1` selalu menjawab JSON. Anggota lain bisa menjalankannya hanya dengan Docker.

## Fase 1: Daftar, masuk, keluar
- [x] `UserResource`
- [x] `POST /auth/daftar`, `POST /auth/masuk`, `POST /auth/keluar`
- [x] Batas percobaan daftar dan masuk
- [x] Token berlaku 90 hari
- [x] Feature test

**Selesai jika** ketiganya bisa dicoba dari Swagger, dan tim Android bisa daftar dan masuk dari emulator.

## Fase 2: Profil
- [ ] `GET` dan `PATCH /profil`
- [ ] `DELETE /profil` dengan kata sandi
- [ ] Feature test

**Selesai jika** nama baru tersimpan, dan hapus akun menghapus semua tokennya.

## Fase 3: Pulihkan kata sandi
- [ ] `POST /auth/lupa-sandi` dengan jawaban yang selalu sama
- [ ] Email berbahasa Indonesia dengan judul netral
- [ ] Tautan selalu memakai `APP_URL`
- [ ] Halaman web ganti kata sandi dan halaman berhasil
- [ ] Batas percobaan lupa sandi
- [ ] Feature test

**Selesai jika** tautan di Mailpit bisa dipakai tepat satu kali, dan token lama tidak berlaku lagi.

## Fase 4: Home server
- [ ] `compose.prod.yaml` berjalan dan semua container sehat
- [ ] Domain dan HTTPS lewat Cloudflare Tunnel atau reverse proxy
- [ ] `APP_ENV=production` dan `APP_DEBUG=false`
- [ ] SMTP sungguhan
- [ ] `sanctum:prune-expired` terjadwal setiap hari
- [ ] Cadangan database harian, dan sudah pernah dicoba dipulihkan
- [ ] Android memakai alamat server publik

**Selesai jika** alur daftar sampai reset kata sandi berhasil dari HP sungguhan dengan email sungguhan.

## Fase 5: Konten edukasi
- [ ] Migrasi enam tabel konten
- [ ] `konten.json` dari tim konten dan `KontenSeeder`
- [ ] `GET /konten` dengan ETag
- [ ] Feature test
- [ ] Android menyimpan hasilnya ke Room

**Selesai jika** konten yang diubah di server muncul di aplikasi, dan aplikasi tetap terbaca saat offline.

## Nanti
Chatbot, dasbor admin, dan push notification. Jangan dikerjakan sebelum ada keputusan.

## Kalau waktunya mepet

Fase 0 sampai 2 sudah cukup untuk menunjukkan aplikasi tersambung ke server saat demo. Server boleh berjalan di laptop pada Wi-Fi yang sama. Fase 3 sampai 5 bisa menyusul, dan aplikasi memakai data tiruan untuk pulihkan kata sandi.
