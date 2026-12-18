<?php

namespace Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Modules\Maintenance\Models\MaintenanceLogAttachment;

class MaintenanceAttachmentController extends Controller
{
    public function download(MaintenanceLogAttachment $attachment)
    {
        abort_unless(
            $attachment->path && Storage::disk('local')->exists($attachment->path),
            404
        );

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
