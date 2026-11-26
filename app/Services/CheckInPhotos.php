<?php

namespace App\Services;

use App\Models\CheckIn;
use App\Support\ImageTools;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores "Tonight" photos safely:
 *  - re-encodes every image with GD, which drops ALL metadata (EXIF, incl. GPS location)
 *  - applies the phone's EXIF rotation first so the photo stays upright
 *  - downsizes to at most 1440px on the long edge (JPEG, quality 82)
 *  - saves to the PRIVATE disk; files are only served through an authorised route
 */
class CheckInPhotos
{
    public const MAX_EDGE = 1440;

    /** @throws \RuntimeException when the file isn't an image GD can read */
    public function store(UploadedFile $file, string $userId): string
    {
        $jpeg = ImageTools::jpeg(ImageTools::fit(ImageTools::load($file->getRealPath()), self::MAX_EDGE), 82);

        $stored = 'check-ins/' . $userId . '/' . Str::uuid() . '.jpg';
        Storage::disk(CheckIn::PHOTO_DISK)->put($stored, $jpeg);

        return $stored;
    }
}
