<?php

namespace Database\Seeders\Content;

use App\Models\Content\TopicDocumentMaster;
use Illuminate\Database\Seeder;

class TopicDocumentMasterSeeder extends Seeder
{
    public function run(): void
    {
        TopicDocumentMaster::query()
            ->where('document_number', '!=', 'FRM-POS-UPA TIK-SMKI-008-01')
            ->where('is_active', true)
            ->update(['is_active' => false, 'updated_at' => now()]);

        TopicDocumentMaster::updateOrCreate(
            ['document_number' => 'FRM-POS-UPA TIK-SMKI-008-01'],
            [
                'published_at' => now()->toDateString(),
                'revision_number' => '01',
                'is_active' => true,
            ],
        );
    }
}
