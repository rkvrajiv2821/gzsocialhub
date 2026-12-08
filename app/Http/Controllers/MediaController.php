<?php

namespace App\Http\Controllers;

use App\Models\MediaAsset;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    /** Preview for the signed-in administrator. */
    public function show(MediaAsset $media): StreamedResponse
    {
        return $this->send($media);
    }

    /** Reached only through a signed, expiring link (see routes). */
    public function public(MediaAsset $media): StreamedResponse
    {
        return $this->send($media);
    }

    private function send(MediaAsset $media): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($media->jpeg_path), 404);

        return Storage::disk('local')->response($media->jpeg_path, "image-{$media->id}.jpg", ['Content-Type' => 'image/jpeg']);
    }
}
