<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    /**
     * Display a listing of the bookings.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        
        $bookings = Booking::with(['barber', 'user'])
            ->when($user->role === 'customer', function ($query) use ($user) {
                return $query->where('user_id', $user->id);
            })
            ->orderBy('booking_date', 'desc')
            ->orderBy('booking_time', 'desc')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $bookings,
        ]);
    }

    /**
     * Store a newly created booking.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'barber_id' => 'required|exists:barbers,id',
            'booking_date' => 'required|date|after_or_equal:today',
            'booking_time' => 'required|date_format:H:i',
            'notes' => 'nullable|string|max:500',
            'price' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Validasi slot waktu tidak boleh double booking
            $existingBooking = Booking::where('barber_id', $request->barber_id)
                ->where('booking_date', $request->booking_date)
                ->where('booking_time', $request->booking_time)
                ->whereIn('status', ['pending', 'confirmed'])
                ->exists();

            if ($existingBooking) {
                return response()->json([
                    'success' => false,
                    'message' => 'Slot waktu ini sudah dipesan. Silakan pilih waktu lain.',
                ], 409);
            }

            // Buat booking baru
            $booking = Booking::create([
                'user_id' => $request->user()->id,
                'barber_id' => $request->barber_id,
                'booking_date' => $request->booking_date,
                'booking_time' => $request->booking_time,
                'notes' => $request->notes,
                'price' => $request->price,
                'status' => 'pending',
            ]);

            $booking->load(['barber', 'user']);

            // TODO: Kirim notifikasi FCM ke admin
            $this->sendBookingNotification($booking, 'created');

            return response()->json([
                'success' => true,
                'message' => 'Booking berhasil dibuat',
                'data' => $booking,
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat membuat booking',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified booking.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        
        $booking = Booking::with(['barber', 'user'])->find($id);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking tidak ditemukan',
            ], 404);
        }

        // Customer hanya bisa lihat booking miliknya
        if ($user->role === 'customer' && $booking->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke booking ini',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $booking,
        ]);
    }

    /**
     * Update booking status.
     */
    public function updateStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => [
                'required',
                Rule::in(['pending', 'confirmed', 'completed', 'cancelled']),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $booking = Booking::find($id);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking tidak ditemukan',
            ], 404);
        }

        $booking->status = $request->status;
        $booking->save();
        $booking->load(['barber', 'user']);

        // Kirim notifikasi FCM ke user
        $this->sendBookingNotification($booking, 'status_updated');

        return response()->json([
            'success' => true,
            'message' => 'Status booking berhasil diupdate',
            'data' => $booking,
        ]);
    }

    /**
     * Get available time slots for a barber on a specific date.
     */
    public function getAvailableSlots(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'barber_id' => 'required|exists:barbers,id',
            'date' => 'required|date|after_or_equal:today',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Jam operasional (09:00 - 20:00, interval 1 jam)
        $operatingHours = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'];

        // Ambil slot yang sudah dipesan
        $bookedSlots = Booking::where('barber_id', $request->barber_id)
            ->where('booking_date', $request->date)
            ->whereIn('status', ['pending', 'confirmed'])
            ->pluck('booking_time')
            ->map(function ($time) {
                return date('H:i', strtotime($time));
            })
            ->toArray();

        // Filter slot yang tersedia
        $availableSlots = array_values(array_diff($operatingHours, $bookedSlots));

        return response()->json([
            'success' => true,
            'data' => [
                'available_slots' => $availableSlots,
                'booked_slots' => $bookedSlots,
            ],
        ]);
    }

    /**
     * Cancel booking.
     */
    public function cancel(Request $request, $id)
    {
        $user = $request->user();
        $booking = Booking::find($id);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking tidak ditemukan',
            ], 404);
        }

        // Customer hanya bisa cancel booking miliknya
        if ($user->role === 'customer' && $booking->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke booking ini',
            ], 403);
        }

        if ($booking->status === 'completed' || $booking->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Booking tidak dapat dibatalkan',
            ], 400);
        }

        $booking->status = 'cancelled';
        $booking->save();
        $booking->load(['barber', 'user']);

        // Kirim notifikasi FCM
        $this->sendBookingNotification($booking, 'cancelled');

        return response()->json([
            'success' => true,
            'message' => 'Booking berhasil dibatalkan',
            'data' => $booking,
        ]);
    }

    /**
     * Send FCM notification for booking updates.
     */
    private function sendBookingNotification($booking, $action)
    {
        // Implementasi pengiriman FCM akan dijelaskan di dokumentasi
        // Ini adalah placeholder untuk integrasi FCM
        
        // Jika action adalah 'created' atau 'cancelled', kirim ke admin
        // Jika action adalah 'status_updated', kirim ke customer
        
        // Contoh: Menggunakan Laravel FCM package
        // FCM::send($fcmToken, $notification, $data);
    }
}
