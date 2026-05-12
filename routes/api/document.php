<?php

use App\Http\Controllers\Api\V1\Content\DocumentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api.token'])->group(function () {
    Route::get('/documents', [DocumentController::class, 'index']);
    Route::get('/documents/{documentId}/download-info', [DocumentController::class, 'downloadInfo']);
    Route::get('/documents/{documentId}/download', [DocumentController::class, 'download']);
});
