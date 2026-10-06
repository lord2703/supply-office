<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Support\Facades\Storage;

// Serves Activity Design PDFs to signed-in admin and CCIS users. New uploads
// are stored on the private "local" disk; files uploaded before that are
// still read from the public disk.
class ActivityAttachmentController extends Controller
{
    public function show(Activity $activity)
    {
        $path = $activity->attachment_path;
        abort_unless($path, 404);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response(
                    $path,
                    $activity->attachment_original_name ?: 'activity-design.pdf',
                    ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']
                );
            }
        }

        abort(404);
    }
}
