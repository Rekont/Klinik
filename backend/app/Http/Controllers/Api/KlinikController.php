<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Dokter;
use App\Models\Jadwal;
use App\Models\Pasien;
use App\Models\Antrian;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class KlinikController extends Controller
{
    // ==========================================
    // AREA PUBLIK (Tidak butuh Token Login)
    // ==========================================

    // 1. Mengambil Semua Daftar Dokter
    public function getDokter()
    {
        $dokter = Dokter::all();
        
        return response()->json([
            'success' => true,
            'message' => 'Daftar dokter berhasil diambil',
            'data'    => $dokter
        ], 200);
    }

    // 2. Mengambil Jadwal berdasarkan ID Dokter
    public function getJadwal($dokter_id)
    {
        $jadwal = Jadwal::where('dokter_id', $dokter_id)->get();

        return response()->json([
            'success' => true,
            'message' => 'Jadwal dokter berhasil diambil',
            'data'    => $jadwal
        ], 200);
    }

    // 3. Mendaftarkan Pasien Baru (Sekaligus buat akun User)
    public function registerPasien(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'no_hp'    => 'required|string|max:15|unique:pasiens',
            'alamat'   => 'required|string',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => $validator->errors()], 400);
        }

        DB::beginTransaction();

        try {
            // Buat Akun User
            $user = User::create([
                'name'     => $request->nama,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
            ]);

            // Buat Profil Pasien
            $pasien = Pasien::create([
                'user_id' => $user->id,
                'nama'    => $request->nama,
                'no_hp'   => $request->no_hp,
                'alamat'  => $request->alamat,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pasien berhasil didaftarkan, silakan login.',
                'data'    => $pasien
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // 4. Login Pasien
    public function loginPasien(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'no_hp'    => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => $validator->errors()], 400);
        }

        $pasien = Pasien::with('user')->where('no_hp', $request->no_hp)->first();

        if (!$pasien || !$pasien->user || !Hash::check($request->password, $pasien->user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor HP atau password salah.'
            ], 401);
        }

        $token = $pasien->user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'data'    => $pasien,
            'token'   => $token 
        ], 200);
    }

    // ==========================================
    // AREA PRIVAT (Wajib bawa Token Login)
    // ==========================================

    // 5. Mengambil Profil Pasien yang sedang Login
    public function getProfil(Request $request)
    {
        $user = $request->user();
        $pasien = Pasien::where('user_id', $user->id)->first();

        return response()->json([
            'success' => true,
            'data'    => $pasien
        ], 200);
    }

    // 6. Membuat Antrian Baru
    public function daftarAntrian(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dokter_id' => 'required|exists:dokters,id',
            'jadwal_id' => 'required|exists:jadwals,id',
            'tanggal'   => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => $validator->errors()], 400);
        }

        $user = $request->user(); 
        $pasien = Pasien::where('user_id', $user->id)->first();

        if (!$pasien) {
            return response()->json(['success' => false, 'message' => 'Profil pasien tidak ditemukan.'], 404);
        }

        $sudahDaftar = Antrian::where('pasien_id', $pasien->id)
                              ->where('dokter_id', $request->dokter_id)
                              ->where('tanggal', $request->tanggal)
                              ->exists();

        if ($sudahDaftar) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah mengambil antrian untuk dokter ini di tanggal tersebut.'
            ], 400);
        }

        $nomor_antrian_baru = Antrian::generateNomor($request->dokter_id, $request->tanggal);

        $antrian = Antrian::create([
            'pasien_id'     => $pasien->id,
            'dokter_id'     => $request->dokter_id,
            'jadwal_id'     => $request->jadwal_id,
            'tanggal'       => $request->tanggal,
            'nomor_antrian' => $nomor_antrian_baru,
            'status'        => 'menunggu'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil antrian',
            'data'    => $antrian
        ], 201);
    }

    // 7. Melihat Riwayat Antrian Pasien
    public function riwayatAntrian(Request $request)
    {
        $user = $request->user();
        $pasien = Pasien::where('user_id', $user->id)->first();

        if (!$pasien) {
            return response()->json(['success' => false, 'message' => 'Profil pasien tidak ditemukan.'], 404);
        }

        // Ambil riwayat antrian beserta data dokter dan jadwalnya
        $riwayat = Antrian::with(['dokter', 'jadwal'])
                          ->where('pasien_id', $pasien->id)
                          ->orderBy('tanggal', 'desc')
                          ->get();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil riwayat antrian',
            'data'    => $riwayat
        ], 200);
    }

    // 8. Logout Pasien (Hapus Token)
    public function logout(Request $request)
    {
        // Menghapus token yang sedang digunakan saat ini
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil logout'
        ], 200);
    }
}