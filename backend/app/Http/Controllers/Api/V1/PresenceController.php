<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PresenceController extends Controller
{
    public function heartbeat(Request $request)
    {
        $request->user()->update(['last_seen_at' => now()]);

        return response()->json(['message' => 'ok']);
    }
}
