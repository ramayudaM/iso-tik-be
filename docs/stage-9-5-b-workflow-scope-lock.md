# Stage 9.5-B Workflow & Scope Lock

## 1. Ringkasan

Tahap ini memperbaiki kompatibilitas workflow status terhadap frontend lama, mengunci endpoint backlog agar tidak dibuat tanpa bukti UI aktif, dan memastikan dashboard tetap dapat diakses oleh member, product_owner, dan admin.

## 2. Dasar Keputusan

| No | Keputusan | Implementasi |
|----|-----------|--------------|
| 1 | Workflow status mengikuti frontend | Frontend memakai `in_review` sebagai status review utama, sehingga publish mengembalikan `in_review`. |
| 2 | Endpoint lama tidak dipakai frontend tidak dibuat | Endpoint backlog yang hanya ada di service/hook didokumentasikan dan tidak ditambahkan. |
| 3 | Dashboard member boleh berjalan sesuai frontend | `/dashboard/statistics` tetap token-only untuk admin, product_owner, dan member. |

## 3. File yang Dianalisis

| No | File | Temuan |
|----|------|--------|
| 1 | `ISO-TIK-FE-v2/src/pages/topics/index.jsx` | Filter topic memakai `draft`, `in_review`, `changes_requested`, `approved`, `closed`. |
| 2 | `ISO-TIK-FE-v2/src/pages/topics/detail.jsx` | Tombol workflow membaca `status === in_review` untuk approve/request changes. |
| 3 | `ISO-TIK-FE-v2/src/pages/topics/CreateTopic.jsx` | Submit publish mengirim `status: in_review`. |
| 4 | `ISO-TIK-FE-v2/src/pages/topics/detail/WorkflowStates.jsx` | Renderer status memakai `in_review`, tidak memakai `published`. |
| 5 | `ISO-TIK-FE-v2/src/services/topicService.js` | Banyak endpoint backlog tersedia di service, tetapi tidak semua dipakai halaman aktif. |
| 6 | `ISO-TIK-FE-v2/src/pages/dashboard/index.jsx` | Dashboard memakai `useDashboardData`, bukan langsung `useDashboardStats`. |
| 7 | `ISO-TIK-FE-v2/src/services/dashboardHooks.js` | `useDashboardStats` memanggil `/dashboard/stats`, tetapi hook aktif dashboard utama memakai `/dashboard/statistics` via `useDashboardData`. |
| 8 | `iso-tik-be/app/Services/Api/V1/Content/TopicWorkflowService.php` | Freeze sebelumnya dapat mengubah status utama menjadi `frozen`; diperbaiki agar status utama tetap. |
| 9 | `iso-tik-be/app/Http/Resources/Api/V1/Content/TopicResource.php` | Ditambah alias status dan freeze compatibility fields. |
| 10 | `iso-tik-be/app/Services/Api/V1/Dashboard/DashboardStatisticsService.php` | Ditambah count `in_review`, alias `published`, `my_statistics`, `scope`, dan `role`. |

## 4. Hasil Scan Workflow Status Frontend

| Status | Digunakan Frontend | File | Catatan |
|--------|--------------------|------|---------|
| draft | Ya | `topics/index.jsx`, `topics/detail.jsx`, `CreateTopic.jsx` | Status awal dan filter list. |
| published | Tidak sebagai status utama topic | Tidak ditemukan pada topic UI aktif | Hanya kata `published_at` untuk master dokumen. |
| in_review | Ya | `topics/index.jsx`, `topics/detail.jsx`, `WorkflowStates.jsx`, `CreateTopic.jsx` | Status utama setelah publish. |
| changes_requested | Ya | `topics/index.jsx`, `topics/detail.jsx`, `WorkflowStates.jsx` | Status revisi. |
| approved | Ya | `topics/index.jsx`, `topics/detail.jsx`, `WorkflowStates.jsx` | Status approval. |
| closed | Ya | `topics/index.jsx`, `topics/detail.jsx`, `WorkflowStates.jsx` | Status close. |
| frozen | Tidak sebagai status utama topic | `detail.jsx` membaca `is_frozen` atau `frozen_at` | Freeze lebih aman sebagai flag, bukan mengganti status utama. |

## 5. Keputusan Status Workflow Final

Response utama memakai `in_review`. Alasannya:

- Frontend topic list menyediakan filter `in_review`.
- Frontend create topic mode publish mengirim `status: in_review`.
- Frontend topic detail mengaktifkan approve/request changes berdasarkan `status === in_review`.
- Frontend tidak memakai `published` sebagai status utama topic aktif.

Backend tetap menyediakan alias compatibility:

- `status_alias = published` untuk topic `in_review`.
- `legacy_status` berisi status internal database.
- Filter request `status=published` tetap diterima dan dipetakan ke `in_review`.

## 6. Mapping Workflow Internal dan Response

| Internal Status | Response status | Response workflow_status | Alias |
|----------------|-----------------|--------------------------|-------|
| draft | draft | draft | null |
| in_review | in_review | in_review | published |
| published | in_review | in_review | published |
| changes_requested | changes_requested | changes_requested | null |
| approved | approved | approved | null |
| closed | closed | closed | null |
| frozen | frozen hanya pada workflow event | frozen pada workflow event | null |

## 7. Workflow Endpoint Behavior

| Endpoint | Status Sebelum | Status Sesudah | Catatan |
|----------|----------------|----------------|---------|
| `POST /topics/{id}/publish` | draft / changes_requested | in_review | Mengikuti frontend. |
| `POST /topics/{id}/approve` | in_review / changes_requested | approved | Response topic/workflow compatible. |
| `POST /topics/{id}/request-changes` | in_review / approved | changes_requested | Reason/comment tetap diterima. |
| `POST /topics/{id}/close` | approved / changes_requested / in_review | closed | Sesuai endpoint Stage 8.5. |
| `POST /topics/{id}/reopen` | closed | draft | Dipilih sebagai fallback aman. |
| `POST /topics/{id}/freeze` | status existing | status topic tetap, workflow event frozen | `is_frozen = true`, `freeze_status = frozen`. |
| `POST /topics/{id}/unfreeze` | status existing | status topic tetap | `is_frozen = false`. |

## 8. Resource Compatibility

Topic list dan detail menyediakan:

- `status`
- `workflow_status`
- `legacy_status`
- `status_alias`
- `is_frozen`
- `freeze_status`
- `frozen_reason`
- `frozen_until`
- `can_publish`
- `can_approve`
- `can_request_changes`
- `can_close`
- `can_reopen`
- `can_freeze`
- `can_unfreeze`

## 9. Dashboard Topic Status Count

Dashboard topic count menyediakan:

- `draft`
- `in_review`
- `published`
- `changes_requested`
- `approved`
- `closed`
- `frozen`

Untuk compatibility, `published` dan `in_review` berisi count yang sama dari status internal `in_review` dan legacy `published`.

## 10. Backlog Endpoint Decision Lock

| Endpoint | Ada di Backend Lama | Dipanggil Frontend | Dipakai UI Aktif | Keputusan | Catatan |
|----------|---------------------|--------------------|------------------|-----------|---------|
| `PUT /api/v1/topics/{topicId}` | Ya | Service | Tidak terbukti UI aktif | Service-only | Tidak dibuat tahap ini. |
| `DELETE /api/v1/topics/{topicId}` | Ya | Service | Tidak terbukti UI aktif | Service-only | Tidak dibuat tahap ini. |
| `POST /api/v1/topics/{topicId}/restore` | Ya | Service/hook | Tidak terbukti UI aktif | Service-only | Tidak dibuat tahap ini. |
| `GET /api/v1/topics/{topicId}/timeline` | Ya | Service/hook | Tidak terbukti UI aktif | Service-only | Tidak dibuat tahap ini. |
| `GET/POST/PUT/DELETE /api/v1/topics/{topicId}/reviews*` | Ya | Service/hook | Tidak terbukti UI aktif | Service-only | Topic detail aktif memakai input items, bukan reviews legacy. |
| `GET /api/v1/topics/{topicId}/comments` | Ya | Service/hook | Tidak terbukti UI aktif | Service-only | Tidak dibuat tahap ini. |
| `POST /api/v1/comments/{commentId}/reply` | Ya | Service/hook | Tidak terbukti UI aktif | Service-only | Tidak dibuat tahap ini. |
| `POST /api/v1/comments/{commentId}/attachments` | Ya | Service/hook | Tidak terbukti UI aktif | Service-only | Tidak dibuat tahap ini. |
| `GET/POST/DELETE /api/v1/topics/{topicId}/labels*` | Ya | Service/hook | Tidak terbukti UI aktif | Service-only | Tidak dibuat tahap ini. |
| `GET/POST/PUT/DELETE /api/v1/topic-assignments*` | Ya | Service/hook | Tidak terbukti UI aktif | Service-only | Tidak dibuat tahap ini. |
| `GET/POST/PUT/DELETE /api/v1/groups*` | Tidak jelas di backend lama aktif | Service | Tidak terbukti UI aktif | Tetap backlog | Tidak dibuat. |
| `GET /api/v1/audit-logs` | Ya | Tidak ditemukan UI aktif | Tidak | Tetap backlog | Admin audit bukan scope Stage 8. |
| `GET /api/v1/dashboard/stats` | Tidak ada di backend lama | Hook service | Dashboard aktif memakai `useDashboardData` | Service-only / Perlu verifikasi | Alias tidak dibuat tahap ini. |
| `GET /api/v1/child-forums/{id}/discrepancy-forms` | Tidak ditemukan | Hook service | Tidak terbukti UI aktif | Service-only / Perlu verifikasi | Tidak dibuat. |
| `POST /api/v1/input-items/{id}/attachments` | Ya | Service | Tidak terbukti UI aktif | Service-only | Attachment aktif tetap forum attachment. |
| `GET/POST /api/v1/attachments` global | Sebagian legacy | Service | Tidak terbukti UI aktif | Service-only | Tidak dibuat. |
| `GET /api/v1/attachments/{id}` | Legacy metadata | Service | Tidak terbukti UI aktif | Service-only | Download-info aktif sudah tersedia. |

## 11. Dashboard Member Compatibility

- `admin`: dapat membaca statistik global.
- `product_owner`: dapat membaca statistik global sebagai read-only.
- `member`: tetap dapat membaca dashboard tanpa 403 atau 500.
- Response tetap menyediakan key global compatibility.
- Ditambahkan `my_statistics`, `scope`, dan `role` tanpa menghapus key lama.

Key dashboard yang tersedia:

- `statistics`
- `my_statistics`
- `stats`
- `summary`
- `cards`
- `charts`
- `recent_activities`
- `recentActivities`
- `scope`
- `role`

## 12. Endpoint yang Terdampak

| Method | Endpoint | Perubahan |
|--------|----------|-----------|
| POST | `/api/v1/topics/{topicId}/publish` | Menghasilkan status utama `in_review`. |
| POST | `/api/v1/topics/{topicId}/freeze` | Tidak mengganti status utama topic menjadi `frozen`. |
| POST | `/api/v1/topics/{topicId}/unfreeze` | Mempertahankan status utama dan set `is_frozen = false`. |
| GET | `/api/v1/topics` | Filter `published` dan `in_review` saling compatible. |
| GET | `/api/v1/forums/{roomId}/topics` | Filter status compatible. |
| GET | `/api/v1/topics/{topicId}` | Resource status alias dan freeze fields tersedia. |
| GET | `/api/v1/dashboard/statistics` | Member/product_owner/admin compatible; count `published` dan `in_review` tersedia. |

## 13. Test yang Ditambahkan atau Diperbarui

| Test | Status | Catatan |
|------|--------|---------|
| Publish menghasilkan `in_review` | Pass | `TopicWorkflowApiTest`. |
| Publish response punya `workflow_status` dan `status_alias` | Pass | `TopicWorkflowApiTest`. |
| Freeze tidak merusak status utama | Pass | Status topic tetap `draft`, workflow event `frozen`. |
| Unfreeze mengembalikan `is_frozen=false` | Pass | `TopicWorkflowApiTest`. |
| Topic list/detail punya status compatibility fields | Pass | `TopicApiTest`. |
| Dashboard member tidak 403/500 | Pass | `DashboardStatisticsApiTest`. |
| Dashboard product_owner bisa GET | Pass | `DashboardStatisticsApiTest`. |
| Dashboard count punya `published` dan `in_review` | Pass | `DashboardStatisticsApiTest`. |

## 14. Hasil Test

Test spesifik:

```bash
podman exec iso-tik-be-app php artisan test tests/Feature/Api/V1/Content/TopicWorkflowApiTest.php tests/Feature/Api/V1/Content/TopicApiTest.php tests/Feature/Api/V1/Dashboard/DashboardStatisticsApiTest.php
```

Hasil output:

```text
7 passed, 157 assertions
```

Catatan: proses tool melewati batas timeout setelah semua test mencetak status PASS. Full suite dijalankan terpisah pada tahap validasi akhir.

## 15. File yang Diubah

| No | File | Perubahan |
| -- | ---- | --------- |
| 1 | `app/Http/Controllers/Api/V1/Content/TopicWorkflowController.php` | Publish transition memakai `in_review`. |
| 2 | `app/Services/Api/V1/Content/TopicWorkflowService.php` | Freeze tidak lagi mengganti status utama topic. |
| 3 | `app/Services/Api/V1/Content/TopicService.php` | Status `published` dipetakan ke `in_review`; filter status memakai variants. |
| 4 | `app/Http/Resources/Api/V1/Content/TopicResource.php` | Tambah `legacy_status`, `status_alias`, `freeze_status`, `frozen_reason`. |
| 5 | `app/Http/Resources/Api/V1/Content/WorkflowStateResource.php` | Tambah alias status workflow. |
| 6 | `app/Services/Api/V1/Dashboard/DashboardStatisticsService.php` | Tambah count `in_review/published`, `my_statistics`, `scope`, `role`. |
| 7 | `tests/Feature/Api/V1/Content/TopicWorkflowApiTest.php` | Update assertion workflow status. |
| 8 | `tests/Feature/Api/V1/Content/TopicApiTest.php` | Assert resource compatibility fields. |
| 9 | `tests/Feature/Api/V1/Dashboard/DashboardStatisticsApiTest.php` | Assert member/product_owner dashboard dan status counts. |
| 10 | `docs/stage-9-5-b-workflow-scope-lock.md` | Dokumentasi tahap ini. |

## 16. Catatan Perlu Verifikasi

- Apakah `in_review` akan menjadi standard jangka panjang atau hanya compatibility frontend lama.
- Apakah `/dashboard/stats` perlu alias jika nanti ada halaman lama yang benar-benar memakai `useDashboardStats`.
- Apakah member dashboard global akan dipertahankan permanen atau dibatasi setelah UI menyiapkan scoped view.
- Apakah endpoint backlog comments/labels/assignments/reviews/timeline akan masuk fase berikutnya.
- Apakah freeze perlu menyimpan reason khusus pada topic jika schema diperluas di masa depan.

## 17. Keputusan Kesiapan Lanjut Tahap 9.5-C

Status: **Siap lanjut ke Tahap 9.5-C**.
