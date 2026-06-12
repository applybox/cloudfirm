<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $tenant = app('tenant');

        $sortable = [
            'reference'       => 'bookings.reference',
            'job_type'        => 'bookings.job_type',
            'status'          => 'bookings.status',
            'requested_at'    => 'bookings.requested_at',
            'created_at'      => 'bookings.created_at',
            'consumer_name'   => 'bookings.consumer_name',
            'invoice_date'    => 'bookings.invoice_date',
            'collection_date' => 'bookings.collection_date',
            'collection_city' => 'bookings.collection_city',
            'delivery_date'   => 'bookings.delivery_date',
            'delivery_city'   => 'bookings.delivery_city',
            'customer'        => 'clients.company_name',
        ];

        $sortCol = $sortable[$request->sort] ?? 'bookings.requested_at';
        $sortDir = strtolower($request->direction) === 'asc' ? 'asc' : 'desc';

        $bookings = Booking::from('bookings')
            ->where('bookings.tenant_id', $tenant->id)
            ->leftJoin('clients', 'clients.id', '=', 'bookings.client_id')
            ->select('bookings.*')
            ->with(['client', 'items', 'collectionDriver', 'deliveryDriver'])
            ->when($request->status, fn($q, $s) => $q->where('bookings.status', $s))
            ->when($request->client_id, function ($q, $c) {
                $q->whereExists(fn($sub) => $sub->from('clients')
                    ->whereColumn('clients.id', 'bookings.client_id')
                    ->where('clients.public_id', $c));
            })
            ->when($request->live, fn($q) => $q->whereNotIn('bookings.status', ['delivered', 'cancelled', 'rejected']))
            ->when($request->search, function ($q, $s) {
                $q->where(fn($inner) => $inner
                    ->where('bookings.reference', 'like', "%{$s}%")
                    ->orWhere('bookings.consumer_name', 'like', "%{$s}%")
                    ->orWhere('bookings.consumer_phone', 'like', "%{$s}%")
                    ->orWhere('clients.company_name', 'like', "%{$s}%"));
            })
            ->orderBy($sortCol, $sortDir)
            ->paginate($request->per_page ?? 50);

        return response()->json($bookings);
    }

    public function store(Request $request)
    {
        $request->validate([
            'job_type' => 'required|in:collection,delivery,collection_delivery',
            'client_id' => 'nullable|exists:clients,public_id',
            'consumer_name' => 'required|string',
            'consumer_email' => 'nullable|email',
            'consumer_phone' => 'nullable|string',
            'delivery_date' => 'nullable|date',
            'delivery_address' => 'nullable|string',
            'delivery_postcode' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string',
        ]);

        $tenant = app('tenant');

        // Generate reference e.g. CF-0001
        $count = Booking::where('tenant_id', $tenant->id)->count() + 1;
        $prefix = strtoupper(substr($tenant->slug, 0, 2));
        $reference = $prefix . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        $booking = Booking::create([
            ...$request->except('items'),
            'tenant_id' => $tenant->id,
            'reference' => $reference,
            'status' => 'requested',
            'tracking_token' => Str::random(32),
        ]);

        foreach ($request->items as $i => $item) {
            $booking->items()->create([...$item, 'position' => $i + 1]);
        }

        $booking->addTrackingEvent('requested', 'Booking Requested', 'Your booking has been received.');

        return response()->json($booking->load('items'), 201);
    }

    public function show(string $id)
    {
        $tenant = app('tenant');
        $booking = Booking::where('tenant_id', $tenant->id)
            ->where('public_id', $id)
            ->with(['client', 'items', 'trackingEvents', 'handover', 'vehicle', 'collectionDriver', 'deliveryDriver'])
            ->firstOrFail();

        return response()->json($booking);
    }

    public function update(Request $request, string $id)
    {
        $tenant = app('tenant');
        $booking = Booking::where('tenant_id', $tenant->id)->where('public_id', $id)->firstOrFail();
        $oldStatus = $booking->status;
        $booking->update($request->only([
            'status','sub_status','vehicle_id','collection_driver_id','delivery_driver_id',
            'collection_date','delivery_date','price','price_zone','notes',
        ]));

        if ($oldStatus !== $booking->status) {
            $booking->addTrackingEvent($booking->status, ucfirst($booking->status), 'Status updated.');
        }

        return response()->json($booking->fresh());
    }

    public function destroy(string $id)
    {
        $tenant = app('tenant');
        $booking = Booking::where('tenant_id', $tenant->id)->where('public_id', $id)->firstOrFail();
        $booking->delete();
        return response()->json(['message' => 'Booking cancelled']);
    }

    public function addTracking(Request $request, string $id)
    {
        $request->validate(['status' => 'required|string', 'title' => 'required|string', 'description' => 'nullable|string']);
        $tenant = app('tenant');
        $booking = Booking::where('tenant_id', $tenant->id)->where('public_id', $id)->firstOrFail();
        $event = $booking->addTrackingEvent($request->status, $request->title, $request->description);
        return response()->json($event, 201);
    }
}
