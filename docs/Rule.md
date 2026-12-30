# Aturan pengerjaan backend

Berlaku untuk semua anggota dan AI yang membantu menulis kode.

## Privasi, tidak boleh dilanggar

1. Jangan membuat tabel, kolom, atau endpoint untuk usia, jenis kelamin, jawaban, hasil cek, riwayat, pengingat, atau artikel yang dibaca.
2. Jangan menulis isi permintaan, email, kata sandi, atau token ke log.
3. Jangan memasang pelacak atau analitik pihak ketiga.
4. Email dan halaman web tidak menyebut topik kesehatan reproduksi.
5. Data contoh memakai alamat `@example.com`, bukan milik orang sungguhan.

Kalau sebuah fitur butuh melanggar aturan ini, berhenti dan bahas dengan tim dulu.

## Keamanan

1. Semua isian divalidasi sebelum dipakai. Pakai hasil `validate()`, bukan `$request->all()`.
2. Endpoint akun selalu bekerja pada `$request->user()`. Jangan menerima `user_id` dari aplikasi.
3. Jawaban lewat Resource, supaya kolom rahasia tidak ikut keluar.
4. Setiap endpoint publik punya batas percobaan.
5. Query memakai Eloquent atau query builder. Jangan menyusun SQL dari teks isian.
6. `.env`, kunci, dan cadangan database tidak masuk Git maupun image Docker. Perbarui `.env.docker.example` setiap ada variabel baru.
7. Server publik memakai HTTPS dan `APP_DEBUG=false`.

## Kontrak API

1. Perubahan path, nama kolom, atau kode jawaban ditulis dulu di `docs/openapi.yaml` dan disetujui tim Android, baru dikodekan.
2. Menambah kolom baru boleh. Menghapus atau mengganti nama kolom yang sudah dipakai butuh `/api/v2`.
3. Pesan untuk pengguna memakai bahasa Indonesia.
4. PR yang mengubah endpoint wajib mengubah `docs/openapi.yaml` juga. Coba hasilnya di Swagger.

## Kode

1. Nama class dan method mengikuti spesifikasi: `AkunController`, `lupaSandi`. Istilah bawaan Laravel tetap bahasa Inggris.
2. Satu method controller mengerjakan satu hal.
3. Rapikan dengan `docker compose exec api ./vendor/bin/pint` sebelum commit.
4. Jangan menambah package tanpa alasan yang ditulis di PR.
5. Komentar menjelaskan alasan, bukan mengulang isi kode.

## Docker

1. Semua perintah dijalankan lewat container, misalnya `docker compose exec api php artisan migrate`.
2. Perubahan sistem ditulis di `Dockerfile` atau file compose, bukan dipasang manual di dalam container.
3. Data yang harus bertahan disimpan di volume.
4. MySQL tidak membuka port ke luar. Swagger tidak dibuka ke internet.
5. Jangan menjalankan `docker compose down -v` di server, karena database ikut terhapus.

## Database

1. Perubahan tabel selalu lewat migrasi baru. Migrasi yang sudah masuk `main` tidak diubah.
2. Jangan menjalankan `migrate:fresh` atau `migrate:refresh` di server publik, karena semua data terhapus.
3. Seeder aman dijalankan berulang kali (`upsert`).

## Pengujian

1. Setiap endpoint punya test untuk keadaan berhasil, isian salah, dan tanpa token kalau butuh token.
2. `docker compose exec api php artisan test` harus lolos sebelum merge.
3. Memperbaiki bug berarti menambah test yang menangkap bug itu.

## Git

Sama seperti repository Android:

1. `main` selalu bisa dijalankan dan tidak menerima push langsung.
2. Satu tugas satu branch, misalnya `fitur/masuk` atau `perbaikan/pesan-validasi`.
3. PR kecil, dengan satu persetujuan anggota lain.
4. Pesan commit bahasa Indonesia, misalnya "Tambah endpoint daftar".

## Untuk AI

1. Baca [Memory](Memory.md) dan [Phases](Phases.md) dulu, lalu bagian spesifikasi yang terkait.
2. Kerjakan hanya fase yang sedang berjalan.
3. Jangan menghidupkan kembali rancangan 21 Desember (sistem pakar dan pengingat di server).
4. Jangan mengarang isi medis. Isi konten diambil dari data yang diberikan tim.
5. Perbarui Memory dan centang Phases setelah selesai.
