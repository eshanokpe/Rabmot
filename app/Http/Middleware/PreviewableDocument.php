<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\Exception\FileNotFoundException;

/**
 * Lets an admin document download route also serve an in-page preview.
 *
 *   ?preview=1    PDF shown inline; image shown fitted in a small page;
 *                 other types (Word, ...) and missing files get a message page.
 *   ?preview=raw  the file itself, inline (used by the image page).
 *
 * Without ?preview the route downloads as before, except that a file
 * missing from disk returns to the page with a message instead of an
 * error page.
 */
class PreviewableDocument
{
    public const IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function handle(Request $request, Closure $next)
    {
        $mode = $request->query('preview');
        $response = $next($request);

        if ($response instanceof BinaryFileResponse) {
            return $mode ? $this->preview($request, $response, $mode) : $response;
        }

        $missingFile = $response->exception instanceof FileNotFoundException;
        $message = $missingFile
            ? 'The document file could not be found on the server.'
            : ($response->isRedirection() ? session('error') : null);

        if ($message === null) {
            return $response;
        }

        if ($mode) {
            // The message is shown in the preview, not on the next page load
            session()->forget('error');

            return response()->view('admin.partials.document-preview-frame', ['message' => $message]);
        }

        return $missingFile ? back()->with('error', $message) : $response;
    }

    private function preview(Request $request, BinaryFileResponse $response, string $mode)
    {
        $file = $response->getFile();
        $extension = strtolower($file->getExtension());
        $isImage = in_array($extension, self::IMAGE_TYPES, true);

        if ($mode === 'raw' || $extension === 'pdf') {
            if (!$isImage && $extension !== 'pdf') {
                return response()->view('admin.partials.document-preview-frame', ['unsupported' => $extension]);
            }
            $response->headers->set('Content-Type', $extension === 'pdf' ? 'application/pdf' : $file->getMimeType());
            $response->setContentDisposition('inline', $this->asciiName($file->getFilename()));
            $response->headers->set('X-Content-Type-Options', 'nosniff');

            return $response;
        }

        if ($isImage) {
            return response()->view('admin.partials.document-preview-frame', [
                'imageUrl' => $request->fullUrlWithQuery(['preview' => 'raw']),
            ]);
        }

        return response()->view('admin.partials.document-preview-frame', ['unsupported' => $extension ?: 'unknown']);
    }

    private function asciiName(string $name): string
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name);

        return $safe !== '' ? $safe : 'document';
    }
}
