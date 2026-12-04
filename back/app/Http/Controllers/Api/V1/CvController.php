<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\CvFile;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

/** Public: the owner's CV, shown in the browser or downloaded with ?download=1. */
class CvController extends Controller
{
    /** GET /api/v1/cv */
    public function show(Request $request, CvFile $cv): BinaryFileResponse
    {
        $file = $cv->current();
        abort_unless($file !== null, 404, 'Resource not found.');

        $disposition = $request->boolean('download') ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE;

        return response()->file($cv->absolutePath($file['path']), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $cv->downloadName()),
            'Cache-Control' => 'no-cache',
            // a CV carries personal details: people may open it, search engines should not index it
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
