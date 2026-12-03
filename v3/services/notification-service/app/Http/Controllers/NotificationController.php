<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\NotificationService;
use App\Support\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class NotificationController
{
    public function store(Request $request, NotificationService $notifications): JsonResponse
    {
        $id = $request->input('appointment_id');
        if (! is_numeric($id)) {
            throw new ApiException(422, 'appointment_id is required');
        }

        $notifications->send((int) $id);

        return response()->json(['sent' => true]);
    }
}
