<?php

namespace Tests\Feature\Api\V1\Content;

use App\Models\Content\Document;
use Illuminate\Support\Facades\Storage;

class DocumentApiTest extends ContentTestCase
{
    public function test_document_list_download_info_and_download_work(): void
    {
        Storage::fake('public');
        $token = $this->tokenFor('document.admin@iso-tik.test', 'document_admin', 'admin');
        Storage::disk('public')->put('documents/test/document.pdf', 'document-body');
        $document = Document::create([
            'title' => 'Document Test',
            'description' => 'Created for test',
            'original_filename' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen('document-body'),
            'stored_path' => 'documents/test/document.pdf',
            'uploaded_by_user_id' => $this->user('document.admin@iso-tik.test', 'document_admin', 'admin')->id,
        ]);

        $this->getJson('/api/v1/documents?per_page=10', $this->auth($token))
            ->assertOk()
            ->assertJsonStructure(['data' => ['documents', 'items'], 'documents', 'items', 'meta', 'pagination'])
            ->assertJsonFragment(['id' => $document->id]);

        $this->getJson('/api/v1/documents/'.$document->id.'/download-info', $this->auth($token))
            ->assertOk()
            ->assertJsonStructure(['data' => ['document', 'download_url', 'filename', 'mime_type', 'size', 'exists'], 'document', 'download_url']);

        $this->get('/api/v1/documents/'.$document->id.'/download', $this->auth($token))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_document_download_returns_safe_404_for_seed_or_missing_file(): void
    {
        $token = $this->tokenFor('document.missing@iso-tik.test', 'document_missing', 'admin');
        $document = Document::create([
            'title' => 'Missing Document',
            'original_filename' => 'missing.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 0,
            'stored_path' => 'seed://missing.pdf',
            'uploaded_by_user_id' => $this->user('document.missing@iso-tik.test', 'document_missing', 'admin')->id,
        ]);

        $this->getJson('/api/v1/documents/'.$document->id.'/download', $this->auth($token))
            ->assertNotFound()
            ->assertJson(['success' => false, 'message' => 'File not found']);
    }

    public function test_document_endpoint_requires_token(): void
    {
        $this->getJson('/api/v1/documents')->assertUnauthorized();
    }
}
