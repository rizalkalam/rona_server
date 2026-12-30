# Menjalankan backend dengan Docker

Semua bagian backend berjalan di container, jadi laptop dan home server tidak perlu memasang PHP, MySQL, atau Nginx. File-nya sudah ada di folder utama repository.

| File | Isi |
|---|---|
| `Dockerfile` | Satu image untuk web, antrean, dan penjadwal |
| `compose.yaml` | Laptop: API, MySQL, kotak email percobaan, Swagger |
| `compose.prod.yaml` | Home server: API, antrean, penjadwal, MySQL, Swagger, dan tunnel (opsional) |
| `.env.docker.example` | Contoh pengaturan. Salin menjadi `.env` |
| `docs/openapi.yaml` | Isi Swagger |
| `.dockerignore` | File yang tidak ikut masuk image |

## Alamat di laptop

| Alamat | Isi |
|---|---|
| `http://localhost:8000/api/v1` | API |
| `http://localhost:8081` | Swagger |
| `http://localhost:8025` | Semua email yang dikirim aplikasi |
| `http://10.0.2.2:8000/api/v1/` | API dari emulator Android |

Dari HP sungguhan, pakai IP laptop di Wi-Fi yang sama. Android memblokir alamat `http://` secara bawaan, jadi izinkan hanya di build debug.

## Menjalankan setelah clone

```bash
# salin .env.docker.example menjadi .env, lalu ganti kata sandi database
docker compose build
docker compose run --rm api composer install
docker compose up -d
docker compose exec api php artisan key:generate
docker compose exec api php artisan migrate
```

Kalau ID pengguna Linux bukan 1000, isi `UID_LOKAL` dan `GID_LOKAL` di `.env`.

Kalau muncul `Permission denied` (bisa terjadi di Windows kalau file dibuat oleh container lain), samakan pemiliknya:

```bash
docker compose run --rm --no-deps --user root --entrypoint chown api -R 1000:1000 /var/www/html
```

Di Git Bash, awali perintahnya dengan `MSYS_NO_PATHCONV=1`.

## Perintah harian

```bash
docker compose up -d                             # mulai
docker compose exec api php artisan test         # uji
docker compose exec api php artisan migrate      # tabel baru
docker compose logs -f api                       # lihat log
docker compose down                              # berhenti, data tetap ada
```

`docker compose down -v` ikut **menghapus database**. Jangan dipakai di server.

## Pindah ke home server

1. Pasang Docker, lalu clone repository ini.
2. Salin `.env.docker.example` menjadi `.env`, lalu ikuti catatan "Server:" di dalamnya. Yang wajib: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` berisi alamat publik HTTPS, `SESSION_SECURE_COOKIE=true`, `QUEUE_CONNECTION=database`, SMTP, dan kata sandi database yang baru.
3. Buat image dan kunci aplikasi. Tempel hasil perintah kedua ke `APP_KEY`:

   ```bash
   docker compose -f compose.prod.yaml build
   docker run --rm rona-api:latest php artisan key:generate --show
   ```

4. Jalankan. Migrasi database berjalan otomatis:

   ```bash
   docker compose -f compose.prod.yaml up -d
   docker compose -f compose.prod.yaml ps      # tunggu sampai healthy
   curl http://localhost:8020/up
   ```

5. Buka akses HTTPS dengan salah satu cara di bawah.
6. Ganti alamat API di aplikasi Android.

### Akses dari internet

| Cara | Cocok kalau | Pengaturan |
|---|---|---|
| Cloudflare Tunnel | Tidak punya IP publik atau tidak mau membuka port router | Isi `TUNNEL_TOKEN`, arahkan hostname ke `http://api:8080`, lalu tambahkan `--profile tunnel` sebelum `up -d` |
| Reverse proxy yang sudah ada (Caddy, Nginx, Traefik) | Sudah punya IP publik dan domain | Arahkan ke `http://127.0.0.1:8020`, lalu isi `TRUSTED_PROXY=local` di `.env` |

`TRUSTED_PROXY` menentukan cara membaca IP pengguna. Kalau salah, semua orang dianggap satu IP dan cepat terkena batas percobaan.

Di server, API memakai port 8020 dan Swagger 8021, supaya tidak bentrok dengan aplikasi lain. Ganti lewat `API_PORT` dan `SWAGGER_PORT` di `.env`. Keduanya hanya bisa dibuka dari server itu sendiri. Untuk membukanya dari jaringan rumah, isi `API_BIND=0.0.0.0` dan `SWAGGER_BIND=0.0.0.0`. Di Swagger, ganti kolom `alamat` dengan alamat server, termasuk port 8020. Jangan membuka Swagger atau MySQL ke internet.

### Memindahkan data

Hanya perlu kalau data lama ingin dibawa. Di komputer lama:

```bash
docker compose exec -T db sh -c 'exec mysqldump --single-transaction --no-tablespaces -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' > rona.sql
```

Di server baru, setelah langkah 4. Perintah ini menimpa tabel yang ada:

```bash
docker compose -f compose.prod.yaml exec -T db sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < rona.sql
```

Jalankan keduanya dari terminal Linux, macOS, atau Git Bash. PowerShell bisa merusak isi file saat memakai `>`. Hapus `rona.sql` setelah selesai, karena isinya email pengguna.

### Memperbarui aplikasi

```bash
git pull
docker compose -f compose.prod.yaml up -d --build
```

### Cadangan

Jalankan perintah `mysqldump` di atas dengan `-f compose.prod.yaml` setiap hari lewat cron. Simpan salinannya di perangkat lain, dan coba pulihkan sekali sebelum benar-benar dibutuhkan.

## Hal yang sering keliru

- Kata sandi MySQL hanya dibaca saat database pertama kali dibuat. Mengubahnya di `.env` setelah itu tidak mengganti kata sandi di database.
- Setelah mengubah `.env` di server, jalankan lagi `up -d` supaya container dibuat ulang.
- Di laptop `DB_HOST` adalah `db`, bukan `localhost`, karena API dan MySQL berada di container berbeda.
