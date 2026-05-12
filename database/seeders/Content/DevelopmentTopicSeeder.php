<?php

namespace Database\Seeders\Content;

use App\Models\Collaboration\Forum;
use App\Models\Content\Attachment;
use App\Models\Content\Document;
use App\Models\Content\InputItem;
use App\Models\Content\Topic;
use App\Models\Content\TopicDocumentMaster;
use App\Models\Content\TopicVersion;
use App\Models\User;
use App\Models\Workflow\WorkflowState;
use Illuminate\Database\Seeder;

class DevelopmentTopicSeeder extends Seeder
{
    public function run(): void
    {
        $forum = Forum::where('join_code', 'FORUM2026')->firstOrFail();
        $auditor = User::where('email', 'auditor@iso-tik.test')->firstOrFail();
        $auditee = User::where('email', 'auditee@iso-tik.test')->firstOrFail();
        $documentMaster = TopicDocumentMaster::where('document_number', 'FRM-POS-UPA TIK-SMKI-008-01')->firstOrFail();

        $topic = Topic::updateOrCreate(
            ['forum_id' => $forum->id, 'title' => 'Formulir Ketidaksesuaian Development'],
            [
                'document_master_id' => $documentMaster->id,
                'description' => 'Data development minimal untuk validasi list/detail formulir.',
                'status' => 'draft',
                'version_major' => 1,
                'version_minor' => 0,
                'deadline_at' => now()->addMonth(),
                'is_frozen' => false,
                'frozen_until' => null,
                'frozen_by_user_id' => null,
                'created_by_user_id' => $auditor->id,
                'deleted_at' => null,
            ],
        );

        $finding = [
            'document_number' => 'FRM-POS-UPA TIK-SMKI-008-01',
            'issued_date' => now()->toDateString(),
            'revision_number' => '01',
            'audit_code' => 'AUDIT-DEV-001',
            'audited_unit' => 'UPA TIK',
            'audit_date' => now()->toDateString(),
            'auditor' => [
                'name' => $auditor->name,
                'nip' => 'AUD-001',
            ],
            'auditee' => [
                'name' => $auditee->name,
                'nip' => 'ADT-001',
            ],
            'findings' => [
                [
                    'description' => 'Contoh temuan development untuk validasi tampilan frontend.',
                    'clause_references' => ['A.5'],
                    'corrective_action' => 'Melengkapi dokumentasi dan bukti tindak lanjut.',
                ],
            ],
        ];

        $inputItem = InputItem::updateOrCreate(
            ['topic_id' => $topic->id, 'label' => 'Form Temuan Development'],
            [
                'type' => 'finding',
                'value' => json_encode($finding),
                'metadata' => $finding,
                'order_index' => 1,
                'visibility' => 'visible',
                'created_by_user_id' => $auditor->id,
                'deleted_at' => null,
            ],
        );

        TopicVersion::updateOrCreate(
            ['topic_id' => $topic->id, 'version_number' => 1],
            [
                'title' => $topic->title,
                'description' => $topic->description,
                'status' => $topic->status,
                'snapshot_data' => [
                    'topic' => $topic->only(['title', 'description', 'status']),
                    'input_items' => [$finding],
                ],
                'changed_by_user_id' => $auditor->id,
                'change_reason' => 'Initial development seed',
                'change_type' => 'create',
            ],
        );

        WorkflowState::updateOrCreate(
            ['topic_id' => $topic->id, 'to_status' => 'draft'],
            [
                'from_status' => null,
                'reason' => 'Initial development seed',
                'changed_by_user_id' => $auditor->id,
                'changed_at' => now(),
            ],
        );

        Attachment::updateOrCreate(
            ['storage_url' => 'seed://attachments/forum-development-evidence.txt'],
            [
                'forum_id' => $forum->id,
                'input_item_id' => $inputItem->id,
                'filename' => 'forum-development-evidence.txt',
                'content_type' => 'text/plain',
                'size_bytes' => 128,
                'checksum' => null,
                'created_by_user_id' => $auditor->id,
                'deleted_at' => null,
            ],
        );

        Document::updateOrCreate(
            ['stored_path' => 'seed://documents/formulir-ketidaksesuaian-development.pdf'],
            [
                'title' => 'Formulir Ketidaksesuaian Development',
                'description' => 'Metadata dokumen development. File fisik belum disediakan pada tahap seeder.',
                'original_filename' => 'formulir-ketidaksesuaian-development.pdf',
                'mime_type' => 'application/pdf',
                'size_bytes' => 1024,
                'uploaded_by_user_id' => $auditor->id,
                'deleted_at' => null,
            ],
        );
    }
}
