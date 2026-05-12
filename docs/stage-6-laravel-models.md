# Stage 6 Laravel Models

## 1. Ringkasan Model

Model Laravel dibuat berdasarkan `stage-4-database-schema-final.md` dan `stage-5-database-migration-plan.md`. Model hanya mencakup 26 tabel scope aktif dan supporting yang sudah diputuskan pada tahap sebelumnya.

Frontend tidak diubah. Backend lama tidak dijadikan sumber struktur model. Jika ada perbedaan dengan backend lama, model mengikuti schema final.

Keputusan utama:

- Primary key menggunakan UUID.
- Semua model domain memakai trait `App\Models\Concerns\UsesUuid`.
- Tabel PostgreSQL schema namespace tetap dipakai di `$table`, misalnya `auth.users`.
- `App\Models\User` dipertahankan sebagai model auth Laravel untuk tabel `auth.users`.
- Tabel pivot yang memiliki lifecycle dan `deleted_at` dibuat sebagai model biasa, bukan pivot murni.
- Model untuk backlog, DLP, dual-control, security alerts, notifications, labels, comments, assignments, dan permission granular tidak dibuat.

## 2. Struktur Folder Model

```text
app/Models/
├── User.php
├── Auth/
│   ├── LoginHistory.php
│   ├── OtpCode.php
│   ├── Role.php
│   ├── SessionToken.php
│   ├── UserAddress.php
│   ├── UserContact.php
│   ├── UserEmployment.php
│   ├── UserProfile.php
│   └── UserRole.php
├── Collaboration/
│   ├── Forum.php
│   ├── ForumParticipant.php
│   ├── ForumPeriod.php
│   ├── ForumPeriodJoinRequest.php
│   └── ForumPeriodMember.php
├── Concerns/
│   └── UsesUuid.php
├── Content/
│   ├── Attachment.php
│   ├── Document.php
│   ├── InputItem.php
│   ├── Topic.php
│   ├── TopicDocumentMaster.php
│   ├── TopicVersion.php
│   └── UserSignature.php
├── Security/
│   └── AuditLog.php
├── System/
│   ├── Clause.php
│   └── Setting.php
└── Workflow/
    └── WorkflowState.php
```

## 3. Daftar Model Final

| No | Model | Tabel | Status |
|----|-------|-------|--------|
| 1 | `App\Models\User` | `auth.users` | Scope aktif |
| 2 | `App\Models\Auth\UserProfile` | `auth.user_profiles` | Scope aktif |
| 3 | `App\Models\Auth\UserContact` | `auth.user_contacts` | Scope aktif |
| 4 | `App\Models\Auth\UserAddress` | `auth.user_addresses` | Scope aktif |
| 5 | `App\Models\Auth\UserEmployment` | `auth.user_employments` | Scope aktif |
| 6 | `App\Models\Auth\Role` | `auth.roles` | Scope aktif |
| 7 | `App\Models\Auth\UserRole` | `auth.user_roles` | Scope aktif |
| 8 | `App\Models\Auth\LoginHistory` | `auth.login_history` | Scope aktif |
| 9 | `App\Models\Auth\SessionToken` | `auth.session_tokens` | Supporting |
| 10 | `App\Models\Auth\OtpCode` | `auth.otp_codes` | Supporting |
| 11 | `App\Models\Collaboration\ForumPeriod` | `collaboration.forum_periods` | Scope aktif |
| 12 | `App\Models\Collaboration\ForumPeriodMember` | `collaboration.forum_period_members` | Supporting |
| 13 | `App\Models\Collaboration\ForumPeriodJoinRequest` | `collaboration.forum_period_join_requests` | Scope aktif |
| 14 | `App\Models\Collaboration\Forum` | `collaboration.forums` | Scope aktif |
| 15 | `App\Models\Collaboration\ForumParticipant` | `collaboration.forum_participants` | Scope aktif |
| 16 | `App\Models\Content\TopicDocumentMaster` | `content.topic_document_masters` | Scope aktif |
| 17 | `App\Models\Content\Topic` | `content.topics` | Scope aktif |
| 18 | `App\Models\Content\InputItem` | `content.input_items` | Scope aktif |
| 19 | `App\Models\Content\TopicVersion` | `content.topic_versions` | Scope aktif |
| 20 | `App\Models\Workflow\WorkflowState` | `workflow.workflow_states` | Supporting |
| 21 | `App\Models\Content\Attachment` | `content.attachments` | Scope aktif |
| 22 | `App\Models\Content\Document` | `content.documents` | Scope aktif |
| 23 | `App\Models\Content\UserSignature` | `content.user_signatures` | Scope aktif |
| 24 | `App\Models\System\Clause` | `system.clauses` | Scope aktif |
| 25 | `App\Models\System\Setting` | `system.settings` | Scope aktif |
| 26 | `App\Models\Security\AuditLog` | `security.audit_logs` | Supporting |

## 4. Mapping Model ke Tabel

| Domain | Model | `$table` | SoftDeletes |
|--------|-------|----------|-------------|
| Auth | `User` | `auth.users` | Ya |
| Auth | `UserProfile` | `auth.user_profiles` | Ya |
| Auth | `UserContact` | `auth.user_contacts` | Ya |
| Auth | `UserAddress` | `auth.user_addresses` | Ya |
| Auth | `UserEmployment` | `auth.user_employments` | Ya |
| Auth | `Role` | `auth.roles` | Ya |
| Auth | `UserRole` | `auth.user_roles` | Ya |
| Auth | `LoginHistory` | `auth.login_history` | Tidak |
| Auth | `SessionToken` | `auth.session_tokens` | Tidak |
| Auth | `OtpCode` | `auth.otp_codes` | Tidak |
| Collaboration | `ForumPeriod` | `collaboration.forum_periods` | Ya |
| Collaboration | `ForumPeriodMember` | `collaboration.forum_period_members` | Ya |
| Collaboration | `ForumPeriodJoinRequest` | `collaboration.forum_period_join_requests` | Ya |
| Collaboration | `Forum` | `collaboration.forums` | Ya |
| Collaboration | `ForumParticipant` | `collaboration.forum_participants` | Ya |
| Content | `TopicDocumentMaster` | `content.topic_document_masters` | Tidak |
| Content | `Topic` | `content.topics` | Ya |
| Content | `InputItem` | `content.input_items` | Ya |
| Content | `TopicVersion` | `content.topic_versions` | Tidak |
| Workflow | `WorkflowState` | `workflow.workflow_states` | Tidak |
| Content | `Attachment` | `content.attachments` | Ya |
| Content | `Document` | `content.documents` | Ya |
| Content | `UserSignature` | `content.user_signatures` | Ya |
| System | `Clause` | `system.clauses` | Ya |
| System | `Setting` | `system.settings` | Tidak |
| Security | `AuditLog` | `security.audit_logs` | Tidak |

## 5. Relasi Model

| Model | Relasi Utama |
|-------|--------------|
| `User` | profile, contact, address, employment, roles, userRoles, loginHistory, sessionTokens, otpCodes, forum memberships, topics, documents, signatures, auditLogs |
| `UserProfile` | belongsTo user |
| `UserContact` | belongsTo user |
| `UserAddress` | belongsTo user |
| `UserEmployment` | belongsTo user |
| `Role` | users, userRoles |
| `UserRole` | user, role, assignedBy |
| `LoginHistory` | user |
| `SessionToken` | user |
| `OtpCode` | user |
| `ForumPeriod` | creator, members, joinRequests, forums |
| `ForumPeriodMember` | period, user, addedBy |
| `ForumPeriodJoinRequest` | period, requester, reviewer |
| `Forum` | period, responsibleUser, deletedBy, participants, topics, attachments |
| `ForumParticipant` | forum, user, addedBy, removedBy |
| `TopicDocumentMaster` | topics |
| `Topic` | forum, documentMaster, creator, frozenBy, deletedBy, inputItems, versions, workflowStates |
| `InputItem` | topic, creator, deletedBy, attachments |
| `TopicVersion` | topic, changedBy |
| `WorkflowState` | topic, changedBy |
| `Attachment` | forum, inputItem, creator, deletedBy |
| `Document` | uploader |
| `UserSignature` | user, createdBy, updatedBy, deletedBy |
| `Clause` | createdBy, updatedBy |
| `Setting` | updatedBy |
| `AuditLog` | actor |

## 6. Fillable Per Model

| Model | Fillable |
|-------|----------|
| `User` | `name`, `email`, `username`, `password_hash`, `status`, `photo_url`, `last_login_at`, `password_changed_at`, `failed_login_attempts`, `account_locked_at`, `lock_reason`, `created_by`, `updated_by`, `deleted_by` |
| `UserProfile` | `user_id`, `full_name`, `title_prefix`, `title_suffix`, `gender`, `birth_place`, `birth_date`, `marital_status` |
| `UserContact` | `user_id`, `phone_number`, `email_institutional`, `email_personal` |
| `UserAddress` | `user_id`, `address_line1`, `address_line2`, `city`, `province`, `postal_code`, `country` |
| `UserEmployment` | `user_id`, `employee_id`, `lecturer_id`, `student_id`, `faculty`, `department`, `study_program`, `unit`, `office_location`, `functional_position`, `structural_position`, `rank_grade`, `employment_status`, `employment_start_date`, `employment_end_date`, `highest_education` |
| `Role` | `name`, `guard_name`, `display_name`, `description`, `is_system` |
| `UserRole` | `user_id`, `role_id`, `assigned_by`, `assigned_at`, `revoked_at` |
| `LoginHistory` | `user_id`, `login_at`, `logout_at`, `ip_address`, `user_agent`, `device_fingerprint`, `location`, `login_method`, `status`, `failure_reason` |
| `SessionToken` | `user_id`, `token_hash`, `token_type`, `ip_address`, `user_agent`, `device_fingerprint`, `expires_at`, `revoked_at`, `revoke_reason` |
| `OtpCode` | `user_id`, `purpose`, `channel`, `sent_to`, `code_hash`, `attempts`, `max_attempts`, `expires_at`, `consumed_at` |
| `ForumPeriod` | `name`, `period_type`, `start_date`, `end_date`, `join_code`, `is_join_code_active`, `created_by_user_id` |
| `ForumPeriodMember` | `forum_period_id`, `user_id`, `role`, `added_by`, `added_at` |
| `ForumPeriodJoinRequest` | `forum_period_id`, `requester_user_id`, `status`, `reviewed_by_user_id`, `reviewed_at`, `rejection_reason` |
| `Forum` | `forum_period_id`, `name`, `description`, `is_locked`, `is_archived`, `visibility`, `responsible_user_id`, `join_code`, `is_join_code_active`, `deleted_by` |
| `ForumParticipant` | `forum_id`, `user_id`, `role`, `is_responsible_user`, `added_by`, `added_at`, `removed_at`, `removed_by`, `remove_reason` |
| `TopicDocumentMaster` | `document_number`, `published_at`, `revision_number`, `is_active` |
| `Topic` | `forum_id`, `document_master_id`, `title`, `description`, `status`, `version_major`, `version_minor`, `deadline_at`, `is_frozen`, `frozen_until`, `frozen_by_user_id`, `created_by_user_id`, `deleted_by`, `deletion_reason` |
| `InputItem` | `topic_id`, `type`, `label`, `value`, `metadata`, `order_index`, `visibility`, `created_by_user_id`, `deleted_by_user_id`, `deletion_reason` |
| `TopicVersion` | `topic_id`, `version_number`, `title`, `description`, `status`, `snapshot_data`, `changed_by_user_id`, `change_reason`, `change_type` |
| `WorkflowState` | `topic_id`, `from_status`, `to_status`, `reason`, `changed_by_user_id`, `changed_at` |
| `Attachment` | `forum_id`, `input_item_id`, `storage_url`, `filename`, `content_type`, `size_bytes`, `checksum`, `created_by_user_id`, `deleted_by` |
| `Document` | `title`, `description`, `original_filename`, `mime_type`, `size_bytes`, `stored_path`, `uploaded_by_user_id` |
| `UserSignature` | `user_id`, `original_filename`, `mime_type`, `size_bytes`, `stored_path`, `notes`, `created_by_user_id`, `updated_by_user_id`, `deleted_by_user_id`, `deletion_reason` |
| `Clause` | `code`, `name`, `description`, `is_active`, `created_by_user_id`, `updated_by_user_id` |
| `Setting` | `key`, `value`, `description`, `updated_by`, `updated_at` |
| `AuditLog` | `actor_user_id`, `entity_type`, `entity_id`, `action`, `severity`, `category`, `details`, `ip_address`, `user_agent`, `timestamp` |

## 7. Casts dan Hidden Attributes

| Model | Casts Penting | Hidden |
|-------|---------------|--------|
| `User` | datetime login/lock/password/timestamps, integer failed attempts | `password_hash` |
| `LoginHistory` | `location` array, login/logout datetime | - |
| `SessionToken` | expiry/revoke datetime | `token_hash` |
| `OtpCode` | attempts integer, expiry/consume datetime | `code_hash` |
| `ForumPeriod` | dates, boolean join code flag | - |
| `Forum` | boolean lock/archive/join code flag | - |
| `ForumParticipant` | boolean responsible flag, added/removed datetime | - |
| `Topic` | version integer, deadline/freeze datetime, boolean frozen | - |
| `InputItem` | `metadata` array, order integer | - |
| `TopicVersion` | `snapshot_data` array, version integer | - |
| `Attachment`, `Document`, `UserSignature` | size integer, timestamps | - |
| `Setting` | `value` array | - |
| `AuditLog` | `details` array, `timestamp` datetime | - |

## 8. Local Scopes

| Scope | Model | Fungsi |
|-------|-------|--------|
| `active()` | `User`, `UserEmployment`, `Role`, `UserRole`, `SessionToken`, `OtpCode`, `ForumPeriod`, `Forum`, `ForumParticipant`, `Topic`, `TopicDocumentMaster`, `Clause` | Filter data aktif sesuai status/flag/tanggal. |
| `archived()` | `Forum`, `Topic` | Filter forum/topic yang diarsipkan atau selesai. |
| `forUser($userId)` | Detail user, session, OTP, login history, role, participant, document, signature, audit | Filter berdasarkan user. |
| `forForum($forumId)` | `Topic`, `Attachment`, `ForumParticipant` | Filter berdasarkan forum. |
| `forTopic($topicId)` | `InputItem`, `TopicVersion`, `WorkflowState` | Filter berdasarkan topic. |
| `forPeriod($periodId)` | `Forum`, `ForumPeriodMember`, `ForumPeriodJoinRequest` | Filter berdasarkan forum period. |
| `pending()` | `ForumPeriodJoinRequest` | Filter request pending. |
| `visible()` | `InputItem` | Filter input item yang tampil di UI. |
| `key($key)` | `Setting` | Lookup setting by key. |
| `forEntity($type, $id)` | `AuditLog` | Lookup audit log target entity. |

## 9. Model yang Sengaja Tidak Dibuat

| Tabel/Fitur | Alasan |
|-------------|--------|
| `auth.permissions` | Permission granular tidak digunakan frontend aktif. |
| `auth.role_permissions` | Role-permission sync tidak masuk scope aktif. |
| `auth.user_permissions` | Permission per user tidak masuk scope aktif. |
| `auth.user_identities` | User identities tidak digunakan frontend aktif. |
| `auth.user_emergency_contacts` | Emergency contacts tidak digunakan frontend aktif. |
| `auth.password_resets`, `auth.password_reset_tokens` | Forgot/reset password tidak ada pada UI aktif. |
| `security.security_alerts` | Security alerts tidak masuk scope aktif. |
| `security.dual_control_requests` | Dual-control tidak masuk scope aktif. |
| `dlp.rules`, `dlp.violations` | DLP tidak digunakan frontend aktif. |
| `content.topic_reviews`, `content.input_item_versions`, `content.file_versions` | Backlog/legacy, tidak digunakan frontend aktif. |
| `discussion.comments`, `discussion.comment_versions` | Comments/replies tidak digunakan frontend aktif. |
| `workflow.topic_assignments` | Assignments tidak digunakan frontend aktif. |
| `system.labels`, `system.topic_labels`, `system.notifications` | Labels/notifications tidak digunakan frontend aktif. |
| Framework tables | Laravel boleh membuat tabel framework terpisah jika stack membutuhkan, tetapi tidak dibuat sebagai model domain Tahap 6. |

## 10. Catatan Perlu Verifikasi

- `App\Models\User` menjadi model utama untuk `auth.users` agar kompatibel dengan Laravel auth; tidak dibuat model duplikat `App\Models\Auth\User`.
- Tabel `system.settings` tidak memiliki `created_at`, sehingga model memakai `CREATED_AT = null`.
- Relasi `content.documents` tetap berdiri sendiri sesuai Tahap 4; tidak ada relasi langsung ke topic/forum.
- Relasi attachment tetap melalui `forum_id` dan optional `input_item_id`; validasi minimal salah satu field harus dilakukan di request/service Tahap berikutnya.
- Scope `Topic::archived()` memakai status `closed` sebagai padanan archive minimal; jika frontend memakai flag lain, perlu disesuaikan saat implementasi API.
- Factory belum dibuat untuk model baru karena Tahap 6 melarang pembuatan factory/seeder utama.

## 11. Keputusan Kesiapan Lanjut Tahap 7

Status: **Siap lanjut dengan catatan**.

Model sudah siap menjadi dasar Tahap 7, yaitu pembuatan request/resource/service/controller API, dengan catatan validasi aplikasi untuk attachment owner, status enum, dan response serializer harus mengikuti kebutuhan frontend aktif.
