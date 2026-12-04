<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\CvFile;
use App\Support\SiteSettings;
use Illuminate\Http\JsonResponse;

/** Public: contact email, WhatsApp and social links shown on the site. */
class SettingController extends Controller
{
    /** GET /api/v1/settings */
    public function show(SiteSettings $settings, CvFile $cv): JsonResponse
    {
        return response()->json(['data' => [...$settings->all(), 'cv' => $cv->publicInfo()]]);
    }
}
