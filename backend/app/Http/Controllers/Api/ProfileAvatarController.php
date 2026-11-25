<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileAvatarController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', 'dimensions:max_width=4096,max_height=4096'],
        ], [
            'avatar.image' => 'Selecione uma imagem válida.',
            'avatar.mimes' => 'Use uma imagem JPG, PNG ou WebP.',
            'avatar.max' => 'A imagem deve ter até 1 MB.',
            'avatar.dimensions' => 'A imagem deve ter até 4096 × 4096 pixels.',
        ]);

        $file = $validated['avatar'];
        $avatar = 'data:'.$file->getMimeType().';base64,'.base64_encode($file->get());
        DB::table('user_avatars')->upsert([
            'user_id' => $request->user()->id,
            'image' => $avatar,
        ], ['user_id'], ['image']);

        return response()->json(['avatar' => $avatar]);
    }
}
