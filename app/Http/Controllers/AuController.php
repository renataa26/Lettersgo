<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Menyimpan, membaca, dan menghapus AU milik akun yang sedang masuk. */
class AuController extends Controller
{
    private const MAX_AU_PER_USER = 200;

    private function fail(string $message, int $code = 400): JsonResponse
    {
        return response()->json(['error' => $message], $code);
    }

    public function index(): Response|JsonResponse
    {
        $user = Auth::user();
        if (! $user) return $this->fail('Kamu belum masuk. Silakan masuk lagi.', 401);

        $rows = DB::table('aus')->where('user_id', $user->id)->orderByDesc('updated_at')->pluck('data');

        // "data" sudah berupa teks JSON; disambung langsung tanpa decode agar cepat
        return response('[' . $rows->implode(',') . ']', 200, ['Content-Type' => 'application/json; charset=utf-8']);
    }

    public function save(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        if (! $user) return $this->fail('Kamu belum masuk. Silakan masuk lagi.', 401);

        $au = $request->json()->all();
        if (($au['id'] ?? null) !== $id || ! is_string($au['title'] ?? null) || ! is_array($au['data'] ?? null)) {
            return $this->fail('Data AU tidak lengkap.');
        }

        $others = DB::table('aus')->where('user_id', $user->id)->where('id', '<>', $id)->count();
        if ($others >= self::MAX_AU_PER_USER) return $this->fail('Jumlah AU sudah mencapai batas.', 422);

        DB::table('aus')->upsert([[
            'user_id' => $user->id,
            'id' => $id,
            'title' => mb_substr($au['title'], 0, 120),
            'data' => json_encode($au, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => time(),
        ]], ['user_id', 'id'], ['title', 'data', 'updated_at']);

        return response()->json(['ok' => true]);
    }

    public function delete(string $id): JsonResponse
    {
        $user = Auth::user();
        if (! $user) return $this->fail('Kamu belum masuk. Silakan masuk lagi.', 401);

        DB::table('aus')->where('user_id', $user->id)->where('id', $id)->delete();

        return response()->json(['ok' => true]);
    }
}
