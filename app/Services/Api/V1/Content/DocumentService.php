<?php

namespace App\Services\Api\V1\Content;

use App\Http\Resources\Api\V1\Content\DocumentResource;
use App\Models\Content\Document;
use App\Services\Api\V1\Security\AuditLogService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentService
{
    public function __construct(private readonly FileStorageService $files, private readonly AuditLogService $audit) {}

    public function index(Request $request): JsonResponse
    {
        $search = $request->input('search') ?: $request->input('q') ?: $request->input('keyword');

        $query = Document::query()
            ->with('uploader')
            ->when($search, fn ($q) => $q->where(fn ($i) => $i
                ->where('title', 'ilike', '%'.$search.'%')
                ->orWhere('description', 'ilike', '%'.$search.'%')
                ->orWhere('original_filename', 'ilike', '%'.$search.'%')));

        $paginator = $query->latest()->paginate((int) $request->integer('per_page', 10));
        $items = collect($paginator->items())->map(fn ($document) => (new DocumentResource($document))->resolve($request))->values()->all();
        $pagination = $this->pagination($paginator);

        return response()->json([
            'success' => true,
            'message' => 'Documents retrieved successfully',
            'data' => ['documents' => $items, 'items' => $items],
            'documents' => $items,
            'items' => $items,
            'meta' => $pagination,
            'pagination' => $pagination,
        ]);
    }

    public function downloadInfo(string $documentId, Request $request): JsonResponse
    {
        $document = Document::with('uploader')->findOrFail($documentId);
        $resource = (new DocumentResource($document))->resolve($request);

        $data = [
            'document' => $resource,
            'download_url' => $resource['download_url'],
            'filename' => $resource['filename'],
            'mime_type' => $resource['mime_type'],
            'size' => $resource['size'],
            'exists' => $resource['exists'],
        ];

        return ApiResponse::success($data, 'Document download info retrieved successfully', 200, $data);
    }

    public function download(string $documentId, Request $request): BinaryFileResponse|StreamedResponse|JsonResponse
    {
        $document = Document::findOrFail($documentId);
        $this->audit->record($request->user(), 'document', $document->id, 'download_document', [], $request);

        return $this->files->download($document->stored_path, $document->original_filename, $document->mime_type);
    }

    private function pagination($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ];
    }
}
