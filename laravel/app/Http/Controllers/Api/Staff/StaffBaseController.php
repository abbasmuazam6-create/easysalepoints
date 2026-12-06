<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Shared helpers for the staff module (general: works for every shop type). */
abstract class StaffBaseController extends Controller
{
    protected function shopOr422(Request $request)
    {
        $shop = $this->resolveShop($request);
        return $shop ?: response()->json(['success' => false, 'message' => 'No shop selected'], 422);
    }

    protected function ok($data = null, string $message = 'OK', int $status = 200)
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data], $status);
    }

    protected function fail(string $message, int $status = 422, $errors = null)
    {
        return response()->json(array_filter(['success' => false, 'message' => $message, 'errors' => $errors], fn ($v) => $v !== null), $status);
    }
}
