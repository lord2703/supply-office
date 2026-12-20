<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

// Keeps the uploaded Activity Design PDFs, on the disk or in the database (ATTACHMENT_STORE).
class AttachmentStore
{
    private const FOLDER = 'activity-attachments';
    private const TABLE  = 'stored_attachments';
    private const DISKS  = ['local', 'public'];

    // Saves an uploaded file and returns its path.
    public static function put(UploadedFile $file): string
    {
        if (config('filesystems.attachments') !== 'database') {
            return $file->store(self::FOLDER, 'local');
        }

        $path = self::FOLDER . '/' . $file->hashName();
        DB::table(self::TABLE)->insert([
            'path'       => $path,
            // Base64, so it is stored the same way in every database.
            'content'    => base64_encode($file->getContent()),
            'created_at' => now(),
        ]);

        return $path;
    }

    // Deletes a file wherever it is kept.
    public static function delete(string $path): void
    {
        foreach (self::DISKS as $disk) {
            Storage::disk($disk)->delete($path);
        }
        DB::table(self::TABLE)->where('path', $path)->delete();
    }

    // Returns the file as a response, or null if it is missing.
    public static function response(string $path, string $name, array $headers = []): ?Response
    {
        foreach (self::DISKS as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path, $name, $headers);
            }
        }

        $content = DB::table(self::TABLE)->where('path', $path)->value('content');
        if ($content === null) {
            return null;
        }

        return response()->streamDownload(function () use ($content) {
            echo base64_decode($content);
        }, $name, $headers, 'inline');
    }
}
