# Catatan proyek backend

Ingatan bersama tim dan AI. Perbarui setiap ada keputusan atau perubahan penting. Jangan isi data pribadi, kata sandi, atau kunci.

## Kondisi terakhir (31 Desember 2026)

- Proyek Laravel 13 sudah dibuat. Folder utama repository adalah proyeknya, dan semua dokumen ada di `docs/`.
- Fase 0 jalan di laptop Windows: API, MySQL, Mailpit, Swagger, Sanctum, dan test dasar.
- Fase 1 (daftar, masuk, keluar) sudah ditulis, lolos feature test, dan dicoba lewat curl. Belum dicoba lewat tombol di Swagger dan dari emulator Android.
- Pesan 401 dan 429 memakai bahasa Indonesia, diatur di `bootstrap/app.php`. Contoh 401 di `openapi.yaml` ikut diubah; beri tahu tim Android.
- Belum: repository GitHub, percobaan clone dari nol, image produksi, home server, Cloudflare Tunnel, SMTP sungguhan, dan sambungan Android.
- Menurut catatan Android 29 Desember, layar Masuk dan Buat akun sudah ada. Repository akun dan sambungan API-nya belum.
- Berikutnya: Fase 2 di [Phases](Phases.md). Hapus akun juga harus menghapus baris `password_reset_tokens` (aturan produk 5 di PRD).

## Keputusan

"Usulan" berarti belum disetujui tim.

| Tanggal | Keputusan | Alasan | Status |
|---|---|---|---|
| 24 Des 2026 | Cek risiko dan pengingat dipindah dari server ke HP | Jawaban sensitif tidak keluar dari HP dan tetap jalan offline | Berlaku |
| 24 Des 2026 | Jawaban dan hasil cek tidak disimpan | Data sangat sensitif, layar riwayat tidak ada | Berlaku |
| 26 Des 2026 | Aplikasi memanggil API lewat Retrofit | | Berlaku |
| 26 Des 2026 | Chatbot ditunda | Menunggu instruksi | Berlaku |
| 30 Des 2026 | Laravel, Sanctum, dan MySQL | Banyak contoh dan mudah dijelaskan | Berlaku |
| 30 Des 2026 | Semua berjalan di Docker | Permintaan kalma, supaya mudah pindah ke home server | Berlaku |
| 30 Des 2026 | API punya Swagger | Permintaan kalma | Berlaku |
| 30 Des 2026 | Swagger membaca `openapi.yaml` yang ditulis tangan | Kontrak bisa disepakati sebelum kode ada, tanpa package tambahan | Usulan |
| 30 Des 2026 | Akses internet lewat Cloudflare Tunnel | Tidak perlu membuka port router | Usulan |
| 30 Des 2026 | Kata sandi baru diisi di halaman web | Aplikasi belum punya layarnya | Usulan |
| 30 Des 2026 | Konten dikirim sekaligus lewat satu endpoint | Server tidak tahu artikel yang dibaca | Usulan |
| 30 Des 2026 | Aturan sistem pakar tetap di dalam aplikasi | Belum disahkan dan tidak perlu server | Usulan |
| 30 Des 2026 | Token berlaku 90 hari | Bawaan Sanctum tidak pernah kedaluwarsa | Usulan |
| 30 Des 2026 | Hapus akun lewat `DELETE /profil` | Pengguna bisa menarik datanya | Usulan |

## Hal yang perlu diingat

- Home server (asus-node): port 8010 (SIREX), 8085 (peminjaman ruangan), dan 8081 (phpMyAdmin) sudah terpakai, menurut catatan yang belum dicek di server. rona. memakai 8020 (API) dan 8021 (Swagger).
- Di Windows, file hasil `composer create-project` dari container dimiliki user 33, sehingga API (user 1000) tidak bisa menulis. Perbaikannya ada di [Docker](Docker.md).
- Ringkasan backend 21 Desember, termasuk versi WhatsApp, sudah tidak berlaku.
- Tanpa `redirectGuestsTo(fn () => null)`, permintaan tanpa token dan tanpa header `Accept` menjawab 500, bukan 401.
- Aturan validasi `lowercase` menolak huruf besar, bukan mengubahnya. Email harus diubah ke huruf kecil sebelum validasi.
- Tautan reset mengikuti header `Host` kalau `URL::forceRootUrl` tidak dipasang. Header itu bisa dipalsukan.
- Di belakang reverse proxy selain Cloudflare, isi `TRUSTED_PROXY=local`. Kalau tidak, semua pengguna terbaca sebagai satu IP.
- MySQL mengirim boolean sebagai 0 dan 1. Ubah `fakta` dan `benar` sebelum dijadikan JSON.
- Isi mitos atau fakta dan kuis masih data contoh. Jurnalnya asli, tetapi belum disahkan dokter atau bidan.
- Kamus punya tujuh istilah di Figma, tetapi baru dua yang punya detail.
- Daftar jurnal ada di `DESAIN-SISTEM-rona.md` bagian 7, di dokumen Android.

## Pertanyaan terbuka

Daftarnya ada di [PRD](PRD.md) bagian "Keputusan yang masih terbuka". Pindahkan ke tabel di atas setelah diputuskan.
