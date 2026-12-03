<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SlotService;
use App\Support\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SlotController
{
    public function reserved(SlotService $slots): JsonResponse
    {
        return response()->json($slots->reserved());
    }

    public function reserve(Request $request, string $id, SlotService $slots): JsonResponse
    {
        $holder = (string) $request->input('holder', '');
        if ($holder === '') {
            throw new ApiException(422, 'Holder is required');
        }

        $doctorRaw = $request->input('doctor_id');
        $doctorId = ($doctorRaw === null || $doctorRaw === '') ? null : (int) $doctorRaw;

        return response()->json($slots->reserve((int) $id, $holder, $doctorId));
    }

    public function release(Request $request, string $id, SlotService $slots): JsonResponse
    {
        $holder = (string) $request->input('holder', '');
        if ($holder === '') {
            throw new ApiException(422, 'Holder is required');
        }

        $slots->release((int) $id, $holder);

        return response()->json(['reserved' => false]);
    }
}
