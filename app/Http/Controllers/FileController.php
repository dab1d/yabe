<?php

namespace App\Http\Controllers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    static $diskName = 'public'; // declared in config/filesystems.php

    static $systemTypes = [
        'profile' => ['png', 'jpg', 'jpeg', 'gif'],
    ];

    static function store(string $type, UploadedFile $file): string
    {
        return $file->store($type, self::$diskName);
    }

    static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::$diskName)->delete($path);
        }
    }
}
