# PRD backend rona.

Backend ini mengurus akun pengguna aplikasi Android rona. dan, setelah itu, pembaruan konten edukasi. Aplikasinya membantu remaja 10–19 tahun mengecek keluhan kesehatan reproduksi secara privat.

**Acuan kontrak API: [openapi.yaml](openapi.yaml)**, yang tampil di Swagger. Penjelasan dan contoh kodenya ada di [SPESIFIKASI-BACKEND-rona.md](SPESIFIKASI-BACKEND-rona.md). Kalau dokumen lain berbeda soal path, kolom, atau kode jawaban, ikuti `openapi.yaml`.

Dokumen lain: [Architecture](Architecture.md) · [Design](Design.md) · [Docker](Docker.md) · [Rule](Rule.md) · [Phases](Phases.md) · [Memory](Memory.md)

## Tujuan versi pertama

Pengguna aplikasi bisa daftar, masuk, memulihkan kata sandi, mengubah profil, dan keluar lewat server sungguhan, bukan data tiruan. Server menyimpan data sesedikit mungkin.

## Pengguna

| Pihak | Kebutuhan |
|---|---|
| Remaja pengguna aplikasi | Akun yang aman dan bisa dihapus |
| Tim Android | API yang bentuknya tetap dan pesan kesalahan yang jelas |
| Tim konten | Memperbarui artikel dan kuis tanpa merilis aplikasi baru (tahap 2) |

## Fitur

Kode UC mengikuti PRD Android. BE01 dan BE02 khusus backend.

| Kode | Fitur | Endpoint | Tahap |
|---|---|---|---|
| UC01 | Daftar akun | `POST /auth/daftar` | 1 |
| UC02 | Masuk | `POST /auth/masuk` | 1 |
| UC03 | Pulihkan kata sandi | `POST /auth/lupa-sandi` dan halaman web `/reset-sandi/{token}` | 1 |
| UC13 | Lihat dan ubah profil, keluar | `GET` dan `PATCH /profil`, `POST /auth/keluar` | 1 |
| BE01 | Hapus akun (usulan, layarnya belum ada di Figma) | `DELETE /profil` | 1 |
| BE02 | Kirim konten edukasi | `GET /konten` | 2 |

Fitur lain, seperti cek risiko, pengingat, bantuan darurat, dan cari layanan, berjalan di HP tanpa backend.

## Kebutuhan teknis

- Semua berjalan di Docker, sehingga pindah ke home server cukup dengan menyalin repository, `.env`, dan data.
- API punya dokumentasi Swagger yang bisa dipakai mencoba endpoint.

## Tidak dikerjakan

- Sistem pakar, riwayat cek risiko, dan pengingat di server
- Skor kuis, lencana, dan peringkat
- Chatbot, menunggu instruksi
- Dasbor admin atau pakar. Konten diisi lewat seeder
- Push notification
- Masuk dengan Google atau media sosial

## Aturan produk

1. Usia, jenis kelamin, jawaban, hasil cek, dan artikel yang dibaca **tidak pernah** dikirim ke server.
2. Data akun hanya nama panggilan, email, dan kata sandi yang sudah di-hash.
3. Pesan masuk dan lupa sandi tidak membocorkan email mana yang terdaftar.
4. Email dari server tidak menyebut topik kesehatan reproduksi.
5. Menghapus akun juga menghapus semua token dan permintaan resetnya.
6. Semua pesan untuk pengguna memakai bahasa Indonesia dan tidak menghakimi.
7. Konten yang belum disahkan dokter atau bidan punya `disahkan_oleh` kosong, supaya aplikasi bisa menandainya sebagai contoh.

## Versi pertama selesai jika

- Semua poin tahap 1 di spesifikasi bagian 9 terpenuhi.
- Aplikasi Android berhasil daftar, masuk, ubah profil, dan keluar lewat server ini.
- Backend berjalan di home server dengan `compose.prod.yaml`, dan Swagger sesuai dengan API.

## Keputusan yang masih terbuka

- [ ] Nama anggota yang mengerjakan backend
- [ ] Repository: usulan `rona-api`, terpisah dari repository Android
- [ ] Domain dan cara membuka home server ke internet: usulan Cloudflare Tunnel
- [ ] Layanan SMTP untuk email sungguhan
- [ ] Persetujuan orang tua untuk akun anak (Pasal 25 UU 27/2022), sebelum rilis publik
- [ ] Tombol hapus akun di aplikasi
- [ ] Ubah email perlu kata sandi atau tidak
