<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DriverLocation;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LocationController extends Controller
{
    // Driver pings their location (every 30s from PWA)
    public function ping(Request $request)
    {
        $request->validate([
            'lat'        => 'required|numeric|between:-90,90',
            'lng'        => 'required|numeric|between:-180,180',
            'accuracy'   => 'nullable|numeric',
            'speed'      => 'nullable|numeric',
            'heading'    => 'nullable|numeric',
            'booking_id' => 'nullable|exists:bookings,id',
            'recorded_at'=> 'nullable|date',
        ]);

        $user   = $request->user();
        $tenant = app('tenant');

        DriverLocation::create([
            'tenant_id'   => $tenant->id,
            'user_id'     => $user->id,
            'booking_id'  => $request->booking_id,
            'lat'         => $request->lat,
            'lng'         => $request->lng,
            'accuracy'    => $request->accuracy,
            'speed'       => $request->speed,
            'heading'     => $request->heading,
            'recorded_at' => $request->recorded_at ?? now(),
        ]);

        return response()->json(['status' => 'ok']);
    }

    // Admin: get current location of all active drivers
    public function activeDrivers(Request $request)
    {
        $tenant = app('tenant');

        // Last known location per driver in the past 5 minutes
        $locations = DriverLocation::where('tenant_id', $tenant->id)
            ->where('recorded_at', '>=', Carbon::now()->subMinutes(5))
            ->with('driver:id,name,public_id')
            ->orderByDesc('recorded_at')
            ->get()
            ->unique('user_id')
            ->values()
            ->map(fn($l) => [
                'driver_id'   => $l->driver->public_id,
                'driver_name' => $l->driver->name,
                'lat'         => $l->lat,
                'lng'         => $l->lng,
                'speed'       => $l->speed,
                'heading'     => $l->heading,
                'last_seen'   => $l->recorded_at->toIso8601String(),
                'booking_id'  => $l->booking_id,
            ]);

        return response()->json($locations);
    }

    // Admin / consumer: get route history for a specific booking
    public function bookingRoute(Request $request, string $bookingPublicId)
    {
        $tenant  = app('tenant');
        $booking = Booking::where('public_id', $bookingPublicId)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        $route = DriverLocation::where('booking_id', $booking->id)
            ->orderBy('recorded_at')
            ->get(['lat', 'lng', 'speed', 'heading', 'recorded_at'])
            ->map(fn($l) => [
                'lat'       => $l->lat,
                'lng'       => $l->lng,
                'speed'     => $l->speed,
                'heading'   => $l->heading,
                'timestamp' => $l->recorded_at->toIso8601String(),
            ]);

        return response()->json($route);
    }

    // Consumer tracking: live driver position for a booking (by tracking token)
    public function liveForTracking(Request $request, string $token)
    {
        $booking = Booking::where('tracking_token', $token)->firstOrFail();

        $location = DriverLocation::where('booking_id', $booking->id)
            ->where('recorded_at', '>=', Carbon::now()->subMinutes(5))
            ->orderByDesc('recorded_at')
            ->first(['lat', 'lng', 'heading', 'recorded_at']);

        if (!$location) {
            return response()->json(['online' => false]);
        }

        return response()->json([
            'online'    => true,
            'lat'       => $location->lat,
            'lng'       => $location->lng,
            'heading'   => $location->heading,
            'last_seen' => $location->recorded_at->toIso8601String(),
        ]);
    }
}
