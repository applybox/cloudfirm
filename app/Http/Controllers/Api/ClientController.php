<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $tenant = app('tenant');
        $clients = Client::where('tenant_id', $tenant->id)
            ->select('public_id', 'company_name', 'contact_name', 'email', 'phone', 'status')
            ->when($request->search, fn($q, $s) => $q->where('company_name', 'like', "%$s%"))
            ->orderBy('company_name')
            ->paginate($request->per_page ?? 25);

        return response()->json($clients);
    }

    public function store(Request $request)
    {
        $tenant = app('tenant');
        $request->validate([
            'company_name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string',
        ]);

        $client = Client::create([
            ...$request->only('company_name','contact_name','email','phone','billing_email','billing_address','billing_city','billing_postcode','vat_number','rate_type','status'),
            'tenant_id' => $tenant->id,
            'public_id' => \Illuminate\Support\Str::uuid(),
        ]);

        return response()->json($client, 201);
    }

    public function show(string $id)
    {
        $tenant = app('tenant');
        $client = Client::where('tenant_id', $tenant->id)->where('public_id', $id)->firstOrFail();
        return response()->json($client);
    }

    public function update(Request $request, string $id)
    {
        $tenant = app('tenant');
        $client = Client::where('tenant_id', $tenant->id)->where('public_id', $id)->firstOrFail();
        $client->update($request->only('company_name','contact_name','email','phone','billing_email','billing_address','billing_city','billing_postcode','vat_number','rate_type','status'));
        return response()->json($client);
    }

    public function destroy(string $id)
    {
        $tenant = app('tenant');
        $client = Client::where('tenant_id', $tenant->id)->where('public_id', $id)->firstOrFail();
        $client->delete();
        return response()->json(null, 204);
    }

    public function bookings() { return response()->json([]); }
    public function routes() { return response()->json([]); }
    public function createBooking(Request $request) { return response()->json(['message' => 'coming soon'], 201); }
    public function listBookings() { return response()->json([]); }
    public function getBooking(string $ref) { return response()->json(['message' => 'not found'], 404); }
}
