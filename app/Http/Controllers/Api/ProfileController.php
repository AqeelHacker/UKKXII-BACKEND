<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function siswa(Request $request)
    {
        return response()->json([
            'data' => $request->user()->siswa
        ]);
    }

    public function stan(Request $request)
    {
        return response()->json([
            'data' => $request->user()->stan
        ]);
    }
}
