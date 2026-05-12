# Stage 5.5 Laravel Project Setup

## 1. Ringkasan Setup

Project Laravel baru dibuat untuk backend rebuild ISO TIK. Frontend tetap tidak diubah, backend lama `iso-tik-api` hanya digunakan sebagai referensi dependency dan pola konfigurasi. Setup tahap ini belum membuat controller, service, model domain, atau API utama.

Setup yang sudah dibuat:

- Project Laravel baru di folder `iso-tik-be`.
- Container app berbasis PHP 8.4 CLI Alpine.
- PostgreSQL 15 via Podman Compose.
- Konfigurasi `.env.example` untuk PostgreSQL, frontend URL, CORS, file storage, queue sync, dan cache array.
- Route health check `GET /api/health`.
- Struktur folder awal untuk controller API, request, resource, middleware, service, repository, support, dan traits.
- File SQL migration final Tahap 5 disiapkan di `database/migrations/001_create_database_schema.sql`, tetapi belum dijalankan.
- `composer install` sudah berhasil dijalankan melalui container `composer:2`, sehingga `composer.lock` dan `vendor/` tersedia.
- Test awal `php artisan test` sudah lulus melalui container Composer.

## 2. Nama Folder Project

| Item | Nilai |
|------|-------|
| Nama folder | `iso-tik-be` |
| Posisi folder | Sejajar dengan `ISO-TIK-FE-v2` dan `iso-tik-api` |
| Tujuan | Backend Laravel baru hasil rebuild |

## 3. Stack yang Digunakan

| Komponen | Teknologi |
|----------|-----------|
| Backend | Laravel 13 skeleton |
| Database | PostgreSQL 15 |
| Container | Podman + Podman Compose |
| Web server | Laravel development server pada port `8080` |
| PHP version | PHP 8.4 container |
| Auth | Custom Bearer Token berbasis tabel `auth.session_tokens` pada tahap implementasi API |
| Package manager | Composer 2 |

## 4. Dependency dari Backend Lama

| Package | Status | Alasan |
|---------|--------|--------|
| `laravel/framework` | Dipakai | Framework utama backend baru. |
| `laravel/tinker` | Dipakai | Berguna untuk inspeksi lokal saat development. |
| `symfony/yaml` | Tidak dipakai | Tidak ada kebutuhan YAML pada scope API aktif. |
| `darkaonline/l5-swagger` | Tidak dipakai | Dokumentasi Swagger tidak masuk scope setup awal. Dapat dievaluasi ulang setelah API selesai. |
| `fakerphp/faker` | Dipakai | Dibutuhkan testing/factory. |
| `laravel/pail` | Dipakai | Logging dev bawaan Laravel baru. |
| `laravel/pint` | Dipakai | Formatting PHP. |
| `laravel/sail` | Tidak dipakai | Project menggunakan Podman, bukan Sail/Docker. |
| `mockery/mockery` | Dipakai | Dependency testing. |
| `nunomaduro/collision` | Dipakai | Error output test/CLI. |
| `phpunit/phpunit` | Dipakai | Test runner. |
| `laravel/sanctum` | Perlu verifikasi | Frontend memakai Bearer token. Schema final sudah memiliki `auth.session_tokens`, sehingga custom token auth lebih sesuai. Sanctum dapat dipakai hanya jika diputuskan mengganti strategi token. |
| Redis/client package | Tidak dipakai | Queue/cache realtime tidak masuk scope aktif setup. |
| PostgreSQL PHP extension | Dipakai | Dipasang di container melalui `pdo_pgsql`, bukan Composer package. |

## 5. Struktur Folder

Struktur tambahan yang disiapkan:

```text
iso-tik-be/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/
│   │   ├── Requests/
│   │   ├── Resources/
│   │   └── Middleware/
│   ├── Models/
│   ├── Services/
│   ├── Repositories/
│   ├── Support/
│   └── Traits/
├── database/
│   ├── factories/
│   ├── migrations/
│   │   └── 001_create_database_schema.sql
│   └── seeders/
├── docs/
│   └── stage-5-5-laravel-setup.md
├── routes/
│   ├── api.php
│   ├── console.php
│   └── web.php
├── tests/
│   ├── Feature/
│   │   └── HealthCheckTest.php
│   ├── Unit/
│   └── TestCase.php
├── Containerfile
├── podman-compose.yml
└── .env.example
```

## 6. Konfigurasi Podman

File container yang dibuat:

- `Containerfile`
- `podman-compose.yml`
- `.env.testing`

Service:

| Service | Container | Fungsi | Port |
|---------|-----------|--------|------|
| `app` | `iso-tik-be-app` | Laravel app, composer install, artisan serve | `8080:8080` |
| `postgres` | `iso-tik-be-postgres` | PostgreSQL database | `5432:5432` |

Redis, queue worker, pgAdmin, dan Adminer belum diaktifkan karena belum dibutuhkan pada scope setup awal.

## 7. Konfigurasi PostgreSQL

| Item | Nilai |
|------|-------|
| Host container | `postgres` |
| Port | `5432` |
| Database | `iso_tik_be_db` |
| Username | `iso_tik_be_user` |
| Password | `iso_tik_be_password` |
| UUID support | `pgcrypto` diaktifkan oleh SQL migration Tahap 5 |
| JSON support | `jsonb` pada PostgreSQL |

## 8. Konfigurasi Environment

Variable penting pada `.env.example`:

```env
APP_NAME="ISO TIK Backend Rebuild"
APP_ENV=local
APP_URL=http://localhost:8080

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=iso_tik_be_db
DB_USERNAME=iso_tik_be_user
DB_PASSWORD=iso_tik_be_password

FRONTEND_URL=http://localhost:5173
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173,http://host.docker.internal:5173

SESSION_DRIVER=file
QUEUE_CONNECTION=sync
CACHE_STORE=array
FILESYSTEM_DISK=public
```

Frontend lama memiliki `VITE_PROXY_TARGET=http://host.docker.internal:8080` dan `VITE_API_BASE_URL=/api/v1`. Backend baru perlu menyediakan prefix `/api/v1` saat implementasi API utama. Health check tahap setup tersedia di `/api/health`.

## 9. Konfigurasi CORS

File CORS dibuat di `config/cors.php`.

Origin yang diizinkan:

- `http://localhost:5173`
- `http://127.0.0.1:5173`
- `http://host.docker.internal:5173`

Method yang diizinkan:

- `GET`
- `POST`
- `PUT`
- `PATCH`
- `DELETE`
- `OPTIONS`

Header yang diizinkan:

- `Authorization`
- `Content-Type`
- `Accept`
- `Origin`
- `X-Requested-With`
- `Timezone`

## 10. Konfigurasi Auth Awal

Frontend lama memakai Bearer token dari localStorage. Schema final Tahap 4/Tahap 5 sudah menyediakan tabel `auth.session_tokens` untuk access/refresh token.

Keputusan setup awal:

- Tidak memasang Sanctum pada tahap ini.
- Auth utama akan dibuat sebagai custom Bearer Token middleware/service pada tahap implementasi API.
- Sanctum diberi status `Perlu verifikasi` jika nanti tim ingin memakai package token resmi Laravel.
- Endpoint auth belum dibuat pada tahap ini.

Alasan:

- Frontend tidak menggunakan cookie SPA auth.
- Scope schema final sudah mengatur token custom, revoke session, login history, dan refresh token.
- Menambahkan Sanctum sekarang berpotensi membawa tabel/framework behavior di luar schema final.

## 11. Health Check

Endpoint:

```text
GET /api/health
```

Contoh response sukses:

```json
{
  "status": "ok",
  "database": "ok",
  "service": "ISO TIK Backend Rebuild"
}
```

Jika database belum siap, response `503` dengan `database: unavailable`.

## 12. Cara Menjalankan Project

Dari folder workspace:

```powershell
cd iso-tik-be
```

Build container:

```powershell
podman-compose build
```

Jalankan container:

```powershell
podman-compose up -d
```

Masuk container app:

```powershell
podman exec -it iso-tik-be-app bash
```

Install dependency jika belum otomatis:

```powershell
podman exec -it iso-tik-be-app composer install
```

Buat `.env` dari example:

```powershell
Copy-Item .env.example .env
```

Generate app key:

```powershell
podman exec -it iso-tik-be-app php artisan key:generate
```

Test koneksi database:

```powershell
podman exec -it iso-tik-be-app php artisan migrate:status
```

Jalankan health check:

```powershell
curl http://localhost:8080/api/health
```

Jalankan test:

```powershell
podman exec -it iso-tik-be-app php artisan test
```

Menjalankan migration final nanti:

```powershell
podman exec -i iso-tik-be-postgres psql -U iso_tik_be_user -d iso_tik_be_db < database/migrations/001_create_database_schema.sql
```

Catatan: command di atas dijalankan dari host yang mendukung redirection ke container. Alternatifnya copy file ke container atau jalankan via `psql` lokal.

## 13. Cara Menghentikan dan Rebuild

Stop container:

```powershell
podman-compose down
```

Rebuild container:

```powershell
podman-compose build --no-cache
podman-compose up -d
```

Hapus volume database jika benar-benar ingin reset data lokal:

```powershell
podman-compose down -v
```

Gunakan `down -v` dengan hati-hati karena akan menghapus data PostgreSQL lokal.

## 14. Catatan Perlu Verifikasi

- URL final frontend perlu dikunci. Saat ini CORS mengizinkan localhost Vite default dan `host.docker.internal:5173`.
- Auth final perlu dipastikan: custom Bearer Token sesuai schema final atau Laravel Sanctum.
- PHP/Composer host tidak tersedia, tetapi `composer install`, `php artisan route:list`, dan `php artisan test` berhasil dijalankan melalui container `composer:2`.
- `podman-compose` belum tersedia di host saat setup dicek. `podman compose version` juga gagal karena koneksi Podman machine belum siap. Aktifkan Podman machine/Podman Compose sebelum menjalankan compose file.
- Redis/queue belum dipasang karena scope aktif belum memerlukan queue worker.
- Storage publik untuk upload/download perlu disiapkan pada tahap implementasi file API, termasuk `php artisan storage:link`.
- pgAdmin/Adminer belum ditambahkan karena tidak wajib.
- SQL migration final tersedia, tetapi belum dijalankan otomatis pada startup app.
- Jika backend baru harus strict Laravel migration PHP, `001_create_database_schema.sql` perlu diterjemahkan pada tahap migration implementation.

## 15. Keputusan Kesiapan Lanjut Tahap 6

Status: **Siap lanjut dengan catatan**.

Project setup sudah siap menjadi dasar Tahap 6, yaitu pembuatan model Laravel berdasarkan migration final, dengan catatan dependency perlu dipasang dari container dan strategi auth final perlu dikunci sebelum implementasi endpoint.
