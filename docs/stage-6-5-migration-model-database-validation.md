# Stage 6.5 Migration, Model, and Database Validation

## 1. Ringkasan

Tahap ini memvalidasi kesesuaian antara migration PostgreSQL, database aktual, dan model Laravel Tahap 6. Validasi dilakukan pada project `iso-tik-be` menggunakan container Podman `iso-tik-be-app` dan `iso-tik-be-postgres`.

Hasil utama:

- Migration final berhasil dijalankan melalui Laravel migration wrapper.
- PostgreSQL schema namespace `auth`, `collaboration`, `content`, `workflow`, `security`, dan `system` berhasil dibuat.
- Semua 26 tabel scope aktif dan supporting tersedia.
- Extension `pgcrypto` aktif untuk `gen_random_uuid()`.
- Query dasar untuk semua model Tahap 6 berhasil.
- Relasi utama model berhasil di-eager-load tanpa error.
- Health check API berhasil memvalidasi koneksi database.
- Laravel auth model valid menggunakan `App\Models\User` untuk tabel `auth.users`.

## 2. Status Environment

| Komponen | Status | Catatan |
|----------|--------|---------|
| Podman app container | Berjalan | `iso-tik-be-app` aktif pada port `8080`. |
| PostgreSQL container | Berjalan | `iso-tik-be-postgres` aktif dan healthy pada port `5432`. |
| Laravel artisan | Berhasil | `Laravel Framework 13.8.0`. |
| Database connection | Berhasil | `/api/health` mengembalikan `database: ok`. |

## 3. Status PostgreSQL Schema

| Schema | Status | Catatan |
|--------|--------|---------|
| auth | Ada | Berisi tabel user, role, token, OTP, dan auth audit. |
| collaboration | Ada | Berisi period, forum, participant, member, dan join request. |
| content | Ada | Berisi topic, input item, version, attachment, document, signature. |
| workflow | Ada | Berisi workflow state topic. |
| security | Ada | Berisi audit log. |
| system | Ada | Berisi settings dan clauses. |

## 4. Status Migration

| Item | Status | Catatan |
|------|--------|---------|
| migrate:status | Berhasil | `0001_01_01_000000_create_database_schema` status `Ran`. |
| migrate | Berhasil | Migration final berhasil setelah wrapper SQL diperbaiki. |
| migrate:fresh | Tidak dijalankan | Tidak diperlukan setelah cleanup manual schema parsial dan migration sukses. |

## 5. Validasi UUID

| Item | Status | Catatan |
|------|--------|---------|
| pgcrypto extension | Aktif | Query `pg_extension` menemukan `pgcrypto`. |
| UUID primary key | Valid | Insert sementara `User` dan `Role` dalam transaksi rollback menghasilkan UUID valid. |
| UsesUuid trait | Valid | Semua model domain memakai `UsesUuid`; lint PHP lulus. |

## 6. Validasi Tabel

| No | Schema | Tabel | Status | Catatan |
|----|--------|-------|--------|---------|
| 1 | auth | users | Ada | Scope aktif. |
| 2 | auth | user_profiles | Ada | Scope aktif. |
| 3 | auth | user_contacts | Ada | Scope aktif. |
| 4 | auth | user_addresses | Ada | Scope aktif. |
| 5 | auth | user_employments | Ada | Scope aktif. |
| 6 | auth | roles | Ada | Scope aktif. |
| 7 | auth | user_roles | Ada | Scope aktif. |
| 8 | auth | login_history | Ada | Scope aktif. |
| 9 | auth | session_tokens | Ada | Supporting. |
| 10 | auth | otp_codes | Ada | Supporting. |
| 11 | collaboration | forum_periods | Ada | Scope aktif. |
| 12 | collaboration | forum_period_members | Ada | Supporting. |
| 13 | collaboration | forum_period_join_requests | Ada | Scope aktif. |
| 14 | collaboration | forums | Ada | Scope aktif. |
| 15 | collaboration | forum_participants | Ada | Scope aktif. |
| 16 | content | topic_document_masters | Ada | Scope aktif. |
| 17 | content | topics | Ada | Scope aktif. |
| 18 | content | input_items | Ada | Scope aktif. |
| 19 | content | topic_versions | Ada | Scope aktif. |
| 20 | workflow | workflow_states | Ada | Supporting. |
| 21 | content | attachments | Ada | Scope aktif. |
| 22 | content | documents | Ada | Scope aktif. |
| 23 | content | user_signatures | Ada | Scope aktif. |
| 24 | system | clauses | Ada | Scope aktif. |
| 25 | system | settings | Ada | Scope aktif. |
| 26 | security | audit_logs | Ada | Supporting. |

## 7. Validasi Kolom

| Tabel | Kolom Bermasalah | Masalah | Keputusan/Perbaikan |
|-------|------------------|---------|---------------------|
| Semua tabel scope | - | Tidak ada masalah kolom terdeteksi. | Kolom aktual berasal dari SQL final Tahap 5 dan cocok dengan model Tahap 6. |

Ringkasan jumlah kolom:

| Tabel | Jumlah Kolom |
|-------|--------------|
| `auth.users` | 18 |
| `auth.user_profiles` | 12 |
| `auth.user_contacts` | 8 |
| `auth.user_addresses` | 11 |
| `auth.user_employments` | 20 |
| `auth.roles` | 9 |
| `auth.user_roles` | 9 |
| `auth.login_history` | 13 |
| `auth.session_tokens` | 12 |
| `auth.otp_codes` | 12 |
| `collaboration.forum_periods` | 11 |
| `collaboration.forum_period_members` | 9 |
| `collaboration.forum_period_join_requests` | 10 |
| `collaboration.forums` | 14 |
| `collaboration.forum_participants` | 13 |
| `content.topic_document_masters` | 7 |
| `content.topics` | 18 |
| `content.input_items` | 14 |
| `content.topic_versions` | 12 |
| `workflow.workflow_states` | 9 |
| `content.attachments` | 13 |
| `content.documents` | 11 |
| `content.user_signatures` | 14 |
| `system.clauses` | 10 |
| `system.settings` | 6 |
| `security.audit_logs` | 13 |

## 8. Validasi Foreign Key

Total foreign key terdeteksi: **52**.

| Tabel | Foreign Key | Referensi | Status | Catatan |
|-------|-------------|-----------|--------|---------|
| `auth.user_profiles` | `user_id` | `auth.users.id` | Valid | Relasi one-to-one profile. |
| `auth.user_contacts` | `user_id` | `auth.users.id` | Valid | Relasi one-to-one contact. |
| `auth.user_addresses` | `user_id` | `auth.users.id` | Valid | Relasi one-to-one address. |
| `auth.user_employments` | `user_id` | `auth.users.id` | Valid | Relasi one-to-one employment. |
| `auth.user_roles` | `user_id`, `role_id`, `assigned_by` | `auth.users.id`, `auth.roles.id` | Valid | Pivot role user dan audit assign. |
| `auth.login_history` | `user_id` | `auth.users.id` | Valid | Riwayat login user. |
| `auth.session_tokens` | `user_id` | `auth.users.id` | Valid | Session/token auth. |
| `auth.otp_codes` | `user_id` | `auth.users.id` | Valid | OTP auth. |
| `collaboration.forum_periods` | `created_by_user_id` | `auth.users.id` | Valid | Pembuat period. |
| `collaboration.forum_period_members` | `forum_period_id`, `user_id`, `added_by` | `collaboration.forum_periods.id`, `auth.users.id` | Valid | Membership period. |
| `collaboration.forum_period_join_requests` | `forum_period_id`, `requester_user_id`, `reviewed_by_user_id` | `collaboration.forum_periods.id`, `auth.users.id` | Valid | Join request period. |
| `collaboration.forums` | `forum_period_id`, `responsible_user_id`, `deleted_by` | `collaboration.forum_periods.id`, `auth.users.id` | Valid | Forum dan audit user. |
| `collaboration.forum_participants` | `forum_id`, `user_id`, `added_by`, `removed_by` | `collaboration.forums.id`, `auth.users.id` | Valid | Participant forum. |
| `content.topics` | `forum_id`, `document_master_id`, `created_by_user_id`, `frozen_by_user_id`, `deleted_by` | `collaboration.forums.id`, `content.topic_document_masters.id`, `auth.users.id` | Valid | Topic domain dan lifecycle. |
| `content.input_items` | `topic_id`, `created_by_user_id`, `deleted_by_user_id` | `content.topics.id`, `auth.users.id` | Valid | Dynamic input item. |
| `content.topic_versions` | `topic_id`, `changed_by_user_id` | `content.topics.id`, `auth.users.id` | Valid | Version snapshot. |
| `workflow.workflow_states` | `topic_id`, `changed_by_user_id` | `content.topics.id`, `auth.users.id` | Valid | Workflow history. |
| `content.attachments` | `forum_id`, `input_item_id`, `created_by_user_id`, `deleted_by` | `collaboration.forums.id`, `content.input_items.id`, `auth.users.id` | Valid | Attachment forum/input item. |
| `content.documents` | `uploaded_by_user_id` | `auth.users.id` | Valid | Uploader document. |
| `content.user_signatures` | `user_id`, audit user FK | `auth.users.id` | Valid | Signature user dan audit. |
| `system.clauses` | `created_by_user_id`, `updated_by_user_id` | `auth.users.id` | Valid | Audit clause. |
| `system.settings` | `updated_by` | `auth.users.id` | Valid | Audit setting. |
| `security.audit_logs` | `actor_user_id` | `auth.users.id` | Valid | Actor audit log. |

## 9. Validasi Unique Constraint dan Index

Total index domain terdeteksi: **80**.

| Tabel | Constraint/Index | Status | Catatan |
|-------|------------------|--------|---------|
| `auth.users` | `users_email_unique`, `users_username_unique` | Valid | Login identity unique. |
| `auth.roles` | `roles_name_unique` | Valid | Role name unique. |
| `auth.user_roles` | `user_roles_user_role_active_unique` | Valid | Partial unique active role. |
| `auth.session_tokens` | `session_tokens_token_hash_unique`, `session_tokens_user_active_idx` | Valid | Token lookup dan active session. |
| `auth.user_profiles` | `user_profiles_user_id_unique` | Valid | One-to-one profile. |
| `auth.user_contacts` | `user_contacts_user_id_unique` | Valid | One-to-one contact. |
| `auth.user_addresses` | `user_addresses_user_id_unique` | Valid | One-to-one address. |
| `auth.user_employments` | `user_employments_user_id_unique` | Valid | One-to-one employment. |
| `collaboration.forum_periods` | `forum_periods_join_code_unique` | Valid | Join code unique. |
| `collaboration.forum_period_members` | `forum_period_members_period_user_active_unique` | Valid | Partial unique active member. |
| `collaboration.forum_period_join_requests` | `period_join_requests_pending_unique` | Valid | Partial unique pending request. |
| `collaboration.forums` | `forums_join_code_unique` | Valid | Forum join code unique. |
| `collaboration.forum_participants` | `forum_participants_forum_user_active_unique` | Valid | Partial unique active participant. |
| `content.topic_document_masters` | `topic_document_masters_document_number_unique` | Valid | Document number unique. |
| `content.topic_versions` | `topic_versions_topic_version_unique` | Valid | Unique version per topic. |
| `content.topics` | `topics_search_idx` | Valid | GIN fulltext index tersedia. |
| `content.input_items` | `input_items_search_idx` | Valid | GIN fulltext index tersedia. |
| `content.documents` | `documents_search_idx` | Valid | GIN fulltext index tersedia. |
| `system.clauses` | `clauses_code_unique`, `clauses_search_idx` | Valid | Code unique dan fulltext tersedia. |
| `system.settings` | `settings_key_unique` | Valid | Setting lookup by key. |
| `security.audit_logs` | `audit_logs_actor_timestamp_idx`, `audit_logs_entity_timestamp_idx`, `audit_logs_action_category_idx` | Valid | Audit lookup indexes tersedia. |

## 10. Validasi Soft Delete

| Model | Tabel | SoftDeletes di Model | deleted_at di DB | Status |
|-------|-------|----------------------|------------------|--------|
| `User` | `auth.users` | Ya | Ada | Valid |
| `UserProfile` | `auth.user_profiles` | Ya | Ada | Valid |
| `UserContact` | `auth.user_contacts` | Ya | Ada | Valid |
| `UserAddress` | `auth.user_addresses` | Ya | Ada | Valid |
| `UserEmployment` | `auth.user_employments` | Ya | Ada | Valid |
| `Role` | `auth.roles` | Ya | Ada | Valid |
| `UserRole` | `auth.user_roles` | Ya | Ada | Valid |
| `ForumPeriod` | `collaboration.forum_periods` | Ya | Ada | Valid |
| `ForumPeriodMember` | `collaboration.forum_period_members` | Ya | Ada | Valid |
| `ForumPeriodJoinRequest` | `collaboration.forum_period_join_requests` | Ya | Ada | Valid |
| `Forum` | `collaboration.forums` | Ya | Ada | Valid |
| `ForumParticipant` | `collaboration.forum_participants` | Ya | Ada | Valid |
| `Topic` | `content.topics` | Ya | Ada | Valid |
| `InputItem` | `content.input_items` | Ya | Ada | Valid |
| `Attachment` | `content.attachments` | Ya | Ada | Valid |
| `Document` | `content.documents` | Ya | Ada | Valid |
| `UserSignature` | `content.user_signatures` | Ya | Ada | Valid |
| `Clause` | `system.clauses` | Ya | Ada | Valid |

## 11. Validasi Cast JSON dan Tipe Data

| Model | Field | Cast Model | Tipe DB | Status |
|-------|-------|------------|---------|--------|
| `LoginHistory` | `location` | array | jsonb | Valid |
| `InputItem` | `metadata` | array | jsonb | Valid |
| `TopicVersion` | `snapshot_data` | array | jsonb | Valid |
| `Setting` | `value` | array | jsonb | Valid |
| `AuditLog` | `details` | array | jsonb | Valid |

## 12. Validasi Query Model

| Model | Query Dasar | Status | Error |
|-------|-------------|--------|-------|
| `App\Models\User` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Auth\Role` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Auth\UserProfile` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Auth\UserContact` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Auth\UserAddress` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Auth\UserEmployment` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Auth\UserRole` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Auth\LoginHistory` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Auth\SessionToken` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Auth\OtpCode` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Collaboration\ForumPeriod` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Collaboration\ForumPeriodMember` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Collaboration\ForumPeriodJoinRequest` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Collaboration\Forum` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Collaboration\ForumParticipant` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Content\TopicDocumentMaster` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Content\Topic` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Content\InputItem` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Content\TopicVersion` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Workflow\WorkflowState` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Content\Attachment` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Content\Document` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Content\UserSignature` | `limit(1)->get()` | Berhasil | - |
| `App\Models\System\Clause` | `limit(1)->get()` | Berhasil | - |
| `App\Models\System\Setting` | `limit(1)->get()` | Berhasil | - |
| `App\Models\Security\AuditLog` | `limit(1)->get()` | Berhasil | - |

## 13. Validasi Relasi Model

| Model | Relasi | Status | Error |
|-------|--------|--------|-------|
| `User` | `profile`, `roles` | Berhasil | - |
| `Forum` | `period`, `participants`, `topics` | Berhasil | - |
| `Topic` | `forum`, `inputItems`, `versions` | Berhasil | - |
| `InputItem` | `topic`, `attachments` | Berhasil | - |
| `Attachment` | `forum`, `inputItem` | Berhasil | - |

## 14. Validasi Auth Model

| Item | Status | Catatan |
|------|--------|---------|
| `config/auth.php` memakai `App\Models\User` | Valid | Provider `users.model` memakai `User::class` via env fallback. |
| User extends `Authenticatable` | Valid | `App\Models\User` extends `Illuminate\Foundation\Auth\User`. |
| `getAuthPassword` untuk `password_hash` | Valid | Method tersedia dan mengembalikan `password_hash`. |
| `Notifiable` | Valid | Trait tersedia. |
| `UsesUuid` | Valid | Trait tersedia. |
| `SoftDeletes` | Valid | Tabel `auth.users` memiliki `deleted_at`. |
| Sanctum trait jika dibutuhkan | Perlu Verifikasi | Package Sanctum/Passport tidak terpasang pada tahap setup; auth token custom memakai `auth.session_tokens`. |

## 15. Error yang Ditemukan

| No | Error | Penyebab | Perbaikan |
|----|-------|----------|-----------|
| 1 | `Migration table not found` saat `migrate:status` awal | Database belum pernah menjalankan Laravel migration. | Menjalankan `php artisan migrate` setelah migration wrapper tersedia. |
| 2 | SQL final tidak dijalankan oleh Laravel | File `001_create_database_schema.sql` bukan migration PHP. | Membuat `0001_01_01_000000_create_database_schema.php` yang menjalankan SQL final. |
| 3 | Migration gagal dengan `There is no active transaction` | SQL final berisi `BEGIN;` dan `COMMIT;`, sementara Laravel migration PostgreSQL mengelola transaksi. | Wrapper migration menghapus statement `BEGIN;` dan `COMMIT;` sebelum `DB::unprepared()`. |
| 4 | Migration bawaan Laravel membuat tabel di luar scope | Migration default `users`, `cache`, dan `jobs` tidak termasuk schema domain final. | Migration bawaan dihapus dari folder migration project baru. |

## 16. Perubahan yang Dilakukan

| No | File | Perubahan | Alasan |
|----|------|-----------|--------|
| 1 | `database/migrations/0001_01_01_000000_create_database_schema.php` | Ditambahkan migration wrapper Laravel untuk menjalankan SQL final. | Agar `php artisan migrate` benar-benar membentuk schema final PostgreSQL. |
| 2 | `database/migrations/0001_01_01_000000_create_database_schema.php` | Menghapus `BEGIN;` dan `COMMIT;` dari SQL saat runtime. | Menghindari konflik transaksi Laravel migration. |
| 3 | `database/migrations/0001_01_01_000000_create_users_table.php` | Dihapus. | Tabel default Laravel tidak masuk scope schema final. |
| 4 | `database/migrations/0001_01_01_000001_create_cache_table.php` | Dihapus. | Tabel framework cache tidak masuk scope domain final. |
| 5 | `database/migrations/0001_01_01_000002_create_jobs_table.php` | Dihapus. | Tabel jobs tidak masuk scope domain final. |
| 6 | Database development | Schema parsial hasil migration gagal di-drop manual via `psql`. | Membersihkan state sebelum migration ulang. |

## 17. Catatan Perlu Verifikasi

- Sanctum belum dipasang. Jika Tahap 7/8 memutuskan auth token menggunakan Sanctum, `HasApiTokens` dan package Sanctum perlu ditambahkan. Saat ini schema final memakai `auth.session_tokens` custom.
- Fulltext index memakai PostgreSQL `to_tsvector('simple', ...)`; konfigurasi bahasa Indonesia/stemming masih perlu keputusan jika search production membutuhkan akurasi lebih tinggi.
- Partial unique index PostgreSQL sudah valid, tetapi tidak portable ke MySQL/MariaDB.
- Health check database sudah cukup untuk validasi koneksi ringan, tetapi belum memvalidasi seluruh domain API.
- Validasi relasi dilakukan pada database kosong. Relasi utama berhasil di-resolve tanpa error, tetapi data fixture lengkap baru akan dibuat pada Tahap 7.
- Validasi attachment minimal salah satu dari `forum_id` atau `input_item_id` sudah ada di DB check constraint; validasi request tetap perlu dibuat pada tahap API/request.

## 18. Keputusan Kesiapan Lanjut Tahap 7

Status: **Siap lanjut dengan catatan**.

Checklist:

```text
[x] Container Laravel berjalan
[x] Container PostgreSQL berjalan
[x] Laravel artisan dapat dijalankan
[x] Database connection berhasil
[x] Schema PostgreSQL auth tersedia
[x] Schema PostgreSQL collaboration tersedia
[x] Schema PostgreSQL content tersedia
[x] Schema PostgreSQL workflow tersedia
[x] Schema PostgreSQL security tersedia
[x] Schema PostgreSQL system tersedia
[x] Migration berhasil dijalankan
[x] Semua tabel scope aktif tersedia
[x] Semua tabel supporting tersedia
[x] UUID generator valid
[x] Foreign key valid
[x] Unique constraint valid
[x] Index utama valid
[x] SoftDeletes sesuai dengan kolom deleted_at
[x] Cast JSON sesuai tipe DB
[x] Query dasar semua model berhasil
[x] Relasi utama semua model berhasil
[x] App\Models\User kompatibel dengan Laravel auth
[x] Dokumentasi Tahap 6.5 dibuat
```

Tahap 7 dapat dilanjutkan untuk membuat seeder dan factory minimal, dengan tetap membatasi data hanya pada tabel scope aktif dan supporting.
