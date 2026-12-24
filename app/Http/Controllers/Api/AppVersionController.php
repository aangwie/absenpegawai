<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AndroidRelease;
use Illuminate\Http\JsonResponse;

class AppVersionController extends Controller
{
    /**
     * Informasi versi aplikasi Android terbaru (publik, tanpa cek versi).
     */
    public function __invoke(): JsonResponse
    {
        return response()->json(AndroidRelease::info());
    }
}
