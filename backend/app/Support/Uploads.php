<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class Uploads
{
    public static function store(UploadedFile $file, string $folder): string
    {
        $path = $file->store($folder, 'uploads');

        return 'uploads/'.$path;
    }

    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/')) {
            Storage::disk('uploads')->delete(Str::after($path, 'uploads/'));
        }
    }
}
