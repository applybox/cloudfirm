<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class  extends Controller
{
    public function index() { return response()->json(['message' => ' - coming soon']); }
    public function store(Request ) { return response()->json(['message' => 'coming soon'], 201); }
    public function show(string ) { return response()->json(['message' => 'coming soon']); }
    public function update(Request , string ) { return response()->json(['message' => 'coming soon']); }
    public function destroy(string ) { return response()->json(['message' => 'coming soon']); }
}
