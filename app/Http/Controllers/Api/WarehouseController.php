<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class WarehouseController extends Controller
{
    public function index() { return response()->json(['message' => 'WarehouseController coming soon']); }
    public function store(Request $request) { return response()->json(['message' => 'coming soon'], 201); }
    public function show(string $id) { return response()->json(['message' => 'coming soon']); }
    public function update(Request $request, string $id) { return response()->json(['message' => 'coming soon']); }
    public function destroy(string $id) { return response()->json(['message' => 'coming soon']); }
    public function bookings() { return response()->json(['message' => 'coming soon']); }
    public function routes() { return response()->json(['message' => 'coming soon']); }
    public function createBooking(Request $request) { return response()->json(['message' => 'coming soon'], 201); }
    public function listBookings() { return response()->json(['message' => 'coming soon']); }
    public function getBooking(string $ref) { return response()->json(['message' => 'coming soon']); }
}
