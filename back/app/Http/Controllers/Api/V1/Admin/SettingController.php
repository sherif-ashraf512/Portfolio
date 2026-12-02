<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Support\SiteSettings;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function show(SiteSettings $settings): JsonResponse
    {
        return response()->json(['data' => $settings->all()]);
    }

    public function update(UpdateSettingsRequest $request, SiteSettings $settings): JsonResponse
    {
        return response()->json(['data' => $settings->update($request->validated())]);
    }
}
