<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FcmService
{
    protected $messaging;

    public function __construct()
    {
        $credentialsPath = base_path(config('services.firebase.credentials'));
        
        $factory = (new Factory)->withServiceAccount($credentialsPath);
        $this->messaging = $factory->createMessaging();
    }

    /**
     * Send notification to single device
     */
    public function sendToDevice($fcmToken, $title, $body, $data = [])
    {
        try {
            $notification = Notification::create($title, $body);
            
            $message = CloudMessage::withTarget('token', $fcmToken)
                ->withNotification($notification)
                ->withData($data);

            $this->messaging->send($message);
            
            \Log::info('FCM notification sent successfully', [
                'token' => substr($fcmToken, 0, 20) . '...',
                'title' => $title,
            ]);

            return true;
        } catch (\Exception $e) {
            \Log::error('FCM send failed: ' . $e->getMessage(), [
                'token' => substr($fcmToken, 0, 20) . '...',
                'error' => $e->getMessage(),
            ]);
            
            return false;
        }
    }

    /**
     * Send notification to multiple devices
     */
    public function sendToMultipleDevices(array $fcmTokens, $title, $body, $data = [])
    {
        try {
            $notification = Notification::create($title, $body);
            
            $message = CloudMessage::new()
                ->withNotification($notification)
                ->withData($data);

            $report = $this->messaging->sendMulticast($message, $fcmTokens);

            \Log::info('FCM multicast sent', [
                'success' => $report->successes()->count(),
                'failures' => $report->failures()->count(),
            ]);

            return $report->successes()->count();
        } catch (\Exception $e) {
            \Log::error('FCM multicast failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Send booking notification
     */
    public function sendBookingNotification($booking, $action)
    {
        $user = $booking->user;
        
        if (!$user->fcm_token) {
            return ['success' => false, 'message' => 'No FCM token'];
        }

        $title = '';
        $body = '';
        $data = [
            'type' => 'booking',
            'booking_id' => (string)$booking->id,
            'action' => $action,
        ];

        switch ($action) {
            case 'created':
                $title = 'Booking Baru';
                $body = "Booking baru dari {$user->name} pada {$booking->booking_date}";
                break;
            case 'confirmed':
                $title = 'Booking Dikonfirmasi';
                $body = "Booking Anda pada {$booking->booking_date} telah dikonfirmasi";
                break;
            case 'completed':
                $title = 'Booking Selesai';
                $body = "Terima kasih! Jangan lupa beri rating";
                break;
            case 'cancelled':
                $title = 'Booking Dibatalkan';
                $body = "Booking pada {$booking->booking_date} telah dibatalkan";
                break;
        }

        return $this->sendToDevice($user->fcm_token, $title, $body, $data);
    }
}
