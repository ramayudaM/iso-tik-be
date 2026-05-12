# ISO TIK BE

Backend Laravel baru untuk rebuild sistem ISO TIK. Project ini berjalan mandiri menggunakan Podman, Podman Compose, dan PostgreSQL.

Frontend tidak diubah. Backend lama hanya digunakan sebagai referensi analisis, bukan sebagai source code utama.

## 1. Stack

| Komponen | Teknologi |
| --- | --- |
| Backend | Laravel |
| Runtime | PHP 8.4 CLI Alpine |
| Database | PostgreSQL 15 Alpine |
| Container | Podman |
| Compose file | `docker-compose.yml` |
| App container | `iso-tik-be-app` |
| DB container | `iso-tik-be-postgres` |
| API base local | `http://localhost:8080` |

## 2. Prasyarat

Pastikan sudah tersedia:

- Podman
- Podman Compose atau Docker Compose provider yang dapat dipakai oleh `podman compose`
- PowerShell atau terminal lain
- Koneksi internet untuk build image dan pull image PostgreSQL pertama kali

### Install Podman

Windows:

1. Install Podman Desktop dari:
   `https://podman-desktop.io/`
2. Pastikan Podman CLI tersedia di terminal:

```powershell
podman --version
```

3. Buat dan jalankan Podman machine jika belum ada:

```powershell
podman machine init
podman machine start
```

4. Cek status machine:

```powershell
podman machine list
```

Linux:

```bash
sudo apt update
sudo apt install -y podman
podman --version
```

### Install atau cek Podman Compose

Project ini menggunakan `docker-compose.yml`, tetapi dijalankan lewat Podman:

```powershell
podman compose version
```

Jika command di atas menggunakan external compose provider, itu tetap bisa dipakai selama `podman compose -f docker-compose.yml ...` berhasil.

## 3. Environment

Copy file environment:

```powershell
Copy-Item .env.example .env
```

Generate Laravel app key:

```powershell
podman run --rm -v ${PWD}:/app -w /app composer:2 php artisan key:generate --force
```

Konfigurasi penting:

```env
APP_NAME="ISO TIK BE"
APP_URL=http://localhost:8080

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=iso_tik_be_db
DB_USERNAME=iso_tik_be_user
DB_PASSWORD=iso_tik_be_password

FRONTEND_URL=http://localhost:5173
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://localhost:3000,http://localhost:8080
```

Catatan: `DB_HOST=postgres` dipakai karena nama service database di `docker-compose.yml` adalah `postgres`.

## 4. Build Image App

Jalankan dari folder project:

```powershell
cd E:\projects\tik_kp\iso-tik-be
podman build -f Containerfile -t iso-tik-be-app:local .
```

Image yang digunakan compose:

```text
localhost/iso-tik-be-app:local
```

Untuk cek image:

```powershell
podman images
```

## 5. Menjalankan Project

Jalankan app dan database:

```powershell
podman compose -f docker-compose.yml up -d --no-build
```

Jika ingin build ulang image lalu menjalankan:

```powershell
podman build -f Containerfile -t iso-tik-be-app:local .
podman compose -f docker-compose.yml up -d --no-build
```

Cek container:

```powershell
podman ps
```

Container yang harus aktif:

- `iso-tik-be-app`
- `iso-tik-be-postgres`

## 6. Cek Log

Log Laravel app:

```powershell
podman logs iso-tik-be-app --tail 100
```

Log PostgreSQL:

```powershell
podman logs iso-tik-be-postgres --tail 100
```

Jika startup app masih menjalankan `composer install`, tunggu sampai muncul:

```text
INFO  Server running on [http://0.0.0.0:8080].
```

## 7. Test Database

Cek PostgreSQL siap menerima koneksi:

```powershell
podman exec iso-tik-be-postgres pg_isready -U iso_tik_be_user -d iso_tik_be_db
```

Output berhasil:

```text
/var/run/postgresql:5432 - accepting connections
```

Cek dari Laravel:

```powershell
podman exec iso-tik-be-app php artisan migrate:status
```

Jika koneksi database benar, command tidak akan gagal karena error koneksi PostgreSQL.

## 8. Health Check API

Endpoint health check:

```text
GET http://localhost:8080/api/health
```

Cek dari host:

```powershell
Invoke-RestMethod -Uri http://localhost:8080/api/health | ConvertTo-Json -Depth 5
```

Response berhasil:

```json
{
  "status": "ok",
  "database": "ok",
  "service": "ISO TIK BE"
}
```

Jika `database` bernilai `ok`, artinya Laravel sudah berhasil terkoneksi ke PostgreSQL.

## 9. Masuk ke Container

Masuk ke container app:

```powershell
podman exec -it iso-tik-be-app sh
```

Jalankan artisan dari container:

```powershell
podman exec iso-tik-be-app php artisan route:list
podman exec iso-tik-be-app php artisan config:clear
podman exec iso-tik-be-app php artisan cache:clear
```

Jalankan composer dari container:

```powershell
podman exec iso-tik-be-app composer install
```

## 10. Migration Nanti

Tahap ini hanya setup project. Migration final akan dijalankan pada tahap berikutnya.

Jika file migration SQL sudah dipindahkan ke project ini, jalankan sesuai keputusan tahap migration. Untuk saat ini gunakan command berikut hanya untuk cek koneksi:

```powershell
podman exec iso-tik-be-app php artisan migrate:status
```

## 11. Stop dan Rebuild

Matikan container:

```powershell
podman compose -f docker-compose.yml down
```

Matikan container dan hapus volume database:

```powershell
podman compose -f docker-compose.yml down -v
```

Rebuild image:

```powershell
podman build -f Containerfile -t iso-tik-be-app:local .
```

Jalankan ulang:

```powershell
podman compose -f docker-compose.yml up -d --no-build
```

## 12. Troubleshooting

Jika `podman compose` gagal karena machine belum aktif:

```powershell
podman machine start
podman machine list
```

Jika port 8080 atau 5432 sudah dipakai, matikan container lama atau ubah mapping port di `docker-compose.yml`.

Jika API health gagal koneksi database, cek:

```powershell
podman ps
podman logs iso-tik-be-app --tail 100
podman logs iso-tik-be-postgres --tail 100
podman exec iso-tik-be-app php artisan config:clear
```

Pastikan `.env` memakai:

```env
DB_HOST=postgres
DB_DATABASE=iso_tik_be_db
DB_USERNAME=iso_tik_be_user
DB_PASSWORD=iso_tik_be_password
```

## 13. File Penting

| File | Fungsi |
| --- | --- |
| `Containerfile` | Image PHP/Laravel untuk app |
| `docker-compose.yml` | Menjalankan app dan PostgreSQL dengan Podman Compose |
| `.env.example` | Template konfigurasi environment |
| `routes/api.php` | Route API, termasuk `/api/health` |
| `docs/stage-5-5-laravel-setup.md` | Dokumentasi setup tahap 5.5 |

## 14. Status Saat Ini

Project siap dijalankan mandiri dengan:

```powershell
podman compose -f docker-compose.yml up -d --no-build
```

Validasi utama:

```powershell
Invoke-RestMethod -Uri http://localhost:8080/api/health | ConvertTo-Json -Depth 5
```

Status berhasil jika response berisi:

```json
{
  "status": "ok",
  "database": "ok",
  "service": "ISO TIK BE"
}
```
