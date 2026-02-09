<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Siswa;
use App\Models\Stan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // REGISTER SISWA
    public function registerSiswa(Request $request)
    {
        $request->validate([
            'username' => 'required|unique:users,username',
            'password' => 'required|min:6',
            'nama_siswa' => 'required',
            'telp' => 'required',
            'alamat' => 'nullable'
        ]);

        $user = User::create([
            'username' => $request->username,
            'password' => Hash::make($request->password),
            'role' => 'siswa'
        ]);

        Siswa::create([
            'nama_siswa' => $request->nama_siswa,
            'telp' => $request->telp,
            'alamat' => $request->alamat,
            'id_user' => $user->id
        ]);

        return response()->json([
            'message' => 'Register siswa berhasil'
        ], 201);
    }

    // REGISTER ADMIN STAN
    public function registerStan(Request $request)
    {
        $request->validate([
            'username' => 'required|unique:users,username',
            'password' => 'required|min:6',
            'nama_stan' => 'required',
            'nama_pemilik' => 'required',
            'telp' => 'required'
        ]);

        $user = User::create([
            'username' => $request->username,
            'password' => Hash::make($request->password),
            'role' => 'admin_stan'
        ]);

        Stan::create([
            'nama_stan' => $request->nama_stan,
            'nama_pemilik' => $request->nama_pemilik,
            'telp' => $request->telp,
            'id_user' => $user->id
        ]);

        return response()->json([
            'message' => 'Register admin stan berhasil'
        ], 201);
    }

    // LOGIN
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required'
        ]);

        $user = User::where('username', $request->username)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'username' => ['Username atau password salah']
            ]);
        }

        $token = $user->createToken('mobile-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'role' => $user->role,
            'user' => $user
            
        ]);
    }

    public function deleteAccount(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required'
        ]);

        $user = $request->user();

        // CEK USERNAME
        if ($user->username !== $request->username) {
            return response()->json([
                'message' => 'Username tidak sesuai'
            ], 400);
        }

        // CEK PASSWORD
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Password salah'
            ], 400);
        }

        // HAPUS FOTO PROFILE DARI STORAGE
        if ($user->role === 'siswa' && $user->siswa) {
            if ($user->siswa->foto && Storage::exists('public/profile/' . $user->siswa->foto)) {
                Storage::delete('public/profile/' . $user->siswa->foto);
            }
            $user->siswa()->delete();
        }

        if ($user->role === 'admin_stan' && $user->stan) {
            if ($user->stan->foto && Storage::exists('public/profile/' . $user->stan->foto)) {
                Storage::delete('public/profile/' . $user->stan->foto);
            }
            $user->stan()->delete();
        }

        // HAPUS TOKEN
        $user->tokens()->delete();

        // HAPUS RELASI
        if ($user->role === 'siswa') {
            $user->siswa()->delete();
        }

        if ($user->role === 'admin_stan') {
            $user->stan()->delete();
        }

        // HAPUS USER
        $user->delete();

        return response()->json([
            'message' => 'Akun berhasil dihapus'
        ]);
    }

    // LOGOUT
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil'
        ]);
    }
}
