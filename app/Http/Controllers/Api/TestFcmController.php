<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FcmService;
use Illuminate\Http\Request;

class TestFcmController extends Controller
{
    protected $fcmService;

    public function __construct(FcmService $fcmService)
    {
        $this->fcmService = $fcmService;
    }

    public function sendTestNotification(Request $request)
    {
        $request->validate([
            'fcm_token' => 'required|string',
        ]);

        $success = $this->fcmService->sendNotification(
            $request->fcm_token,
            'Test Notification',
            'Ini adalah test notifikasi dari Wiz Barber!',
            ['type' => 'test']
        );

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Notifikasi berhasil dikirim' : 'Gagal mengirim notifikasi',
        ]);
    }
}
