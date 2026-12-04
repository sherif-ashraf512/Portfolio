<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadCvRequest;
use App\Support\CvFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class CvController extends Controller
{
    public function show(CvFile $cv): JsonResponse
    {
        return response()->json(['data' => $cv->ownerInfo()]);
    }

    public function store(UploadCvRequest $request, CvFile $cv): JsonResponse
    {
        $cv->replace($request->file('cv'));

        return response()->json(['data' => $cv->ownerInfo()], 201);
    }

    public function destroy(CvFile $cv): Response
    {
        $cv->delete();

        return response()->noContent();
    }
}
