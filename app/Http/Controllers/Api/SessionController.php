<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function token(Request $request): JsonResponse
    {
        return response()->json(['csrf_token' => $request->session()->token()])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json($request->user()->only(['id', 'name', 'role', 'bank_sampah_id']));
    }
}
