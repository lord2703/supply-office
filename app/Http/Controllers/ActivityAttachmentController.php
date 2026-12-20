<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Support\AttachmentStore;

// Serves the uploaded Activity Design PDFs.
class ActivityAttachmentController extends Controller
{
    // Opens the PDF of an Activity Design.
    public function show(Activity $activity)
    {
        $path = $activity->attachment_path;
        abort_unless($path, 404);

        return AttachmentStore::response(
            $path,
            $activity->attachment_original_name ?: 'activity-design.pdf',
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']
        ) ?? abort(404);
    }
}
