<?php

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\VideoPostController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::apiResource('news', NewsController::class)->only(['show', 'store']);
    Route::apiResource('video-posts', VideoPostController::class)->only(['show', 'store']);
    Route::apiResource('comments', CommentController::class);
});
