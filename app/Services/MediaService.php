<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaService
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * Store the original privately and keep a JPEG copy, because Instagram accepts JPEG only.
     * The file type is decided from its contents, never from its name.
     */
    public function store(UploadedFile $file, Post $post): MediaAsset
    {
        $info = @getimagesize($file->getRealPath());

        if ($info === false || ! isset(self::TYPES[$info['mime']])) {
            $this->fail('Upload a real JPG, PNG or WebP image.');
        }
        if ($file->getSize() > config('social.media.max_kilobytes') * 1024) {
            $this->fail('The image is larger than the allowed size.');
        }
        [$width, $height] = $info;
        if ($width * $height > config('social.media.max_pixels')) {
            $this->fail('The image dimensions are too large to process.');
        }

        $contents = file_get_contents($file->getRealPath());
        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            $this->fail('The image could not be read. It may be damaged.');
        }

        // Flatten transparency onto white before converting to JPEG.
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);
        ob_start();
        imagejpeg($canvas, null, 90);
        $jpeg = ob_get_clean();

        $name = Str::random(40);
        $path = "media/{$name}.".self::TYPES[$info['mime']];
        $jpegPath = "media/{$name}_publish.jpg";
        Storage::disk('local')->put($path, $contents);
        Storage::disk('local')->put($jpegPath, $jpeg);

        return MediaAsset::create([
            'brand_id' => $post->brand_id,
            'post_id' => $post->id,
            'user_id' => $post->user_id,
            'path' => $path,
            'jpeg_path' => $jpegPath,
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'mime_type' => $info['mime'],
            'size' => strlen($contents),
            'width' => $width,
            'height' => $height,
        ]);
    }

    public function delete(MediaAsset $media): void
    {
        $paths = [$media->path, $media->jpeg_path];
        $media->delete();
        // Remove files only once the database change is committed.
        DB::afterCommit(fn () => Storage::disk('local')->delete($paths));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['image' => $message]);
    }
}
