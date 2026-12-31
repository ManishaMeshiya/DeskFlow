<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Ticket;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function show(Attachment $attachment, string $variant = 'original'): StreamedResponse
    {
        $ticket = $attachment->attachable;

        abort_unless($ticket instanceof Ticket, 404);
        Gate::authorize('view', $ticket);

        $path = $variant === 'thumbnail' && $attachment->thumbnail_path
            ? $attachment->thumbnail_path
            : $attachment->path;

        return Storage::disk($attachment->disk)->response($path, $attachment->original_name);
    }
}
