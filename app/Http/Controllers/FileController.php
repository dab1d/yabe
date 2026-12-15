<?php

namespace App\Http\Controllers;

use App\Models\User;

class FileController extends Controller
{
    static $default = 'default.jpg';

    static $diskName = 'public'; // declared in config/filesystems.php

    static $systemTypes = [
        'profile' => ['png', 'jpg', 'jpeg', 'gif'],
        'auction' => ['png', 'jpg', 'jpeg', 'gif'],
        'post' => ['mp3', 'mp4', 'gif', 'png', 'jpg', 'jpeg'],
    ];
    private static function isValidType(string $type): bool
    {
        return array_key_exists($type, self::$systemTypes);
    }

    private static function defaultAsset(string $type): string
    {
        return asset($type . '/' . self::$default);
    }

    private static function getFileName(string $type, int $id): ?string
    {
        return match ($type) {
            'profile' => User::find($id)?->profile_picture,
            default => null,
        };
    }

    static function get(string $type, int $userId): string
    {
        // Validation: upload type
        if (!self::isValidType($type)) {
            return self::defaultAsset($type);
        }

        // Validation: file exists
        $fileName = self::getFileName($type, $userId);

        if ($fileName) {
            return asset($type . '/' . $fileName);
        }

        // Not found: returns default asset
        return self::defaultAsset($type);
    }
    // ...
}
/*
class ProfileUploader extends FileController {
    //
}

class AuctionsUploader extends FileController {
    //
}
class PostUploader extends FileController {
    //
} */

