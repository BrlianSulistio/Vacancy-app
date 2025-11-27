<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * @group Autentikasi
 *
 * API untuk registrasi, login, dan manajemen sesi pengguna.
 */
class AuthController extends Controller
{
    /**
     * Register User Baru
     *
     * Mendaftarkan pengguna baru ke dalam sistem.
     * User wajib memilih role antara **'perusahaan'** atau **'freelancer'**.
     *
     * @bodyParam name string required Nama lengkap pengguna. Example: PT Berlian Sejahtera
     * @bodyParam email string required Alamat email unik. Example: hrd@berlian.com
     * @bodyParam password string required Password minimal 8 karakter. Example: password123
     * @bodyParam role string required Peran pengguna (perusahaan/freelancer). Example: perusahaan
     *
     * @response 201 {
     * "status": "success",
     * "message": "Registrasi berhasil",
     * "data": {
     * "name": "PT Berlian Sejahtera",
     * "email": "hrd@berlian.com",
     * "updated_at": "2023-11-01T10:00:00.000000Z",
     * "created_at": "2023-11-01T10:00:00.000000Z",
     * "id": 1
     * },
     * "role": "perusahaan",
     * "access_token": "1|AbCdEfGhIjKlMnOpQrStUvWxYz123456",
     * "token_type": "Bearer"
     * }
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:perusahaan,freelancer'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            $user->assignRole($request->role);

            $token = $user->createToken('auth_token')->plainTextToken;
            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Registrasi berhasil',
                'data' => $user,
                'role' => $request->role,
                'access_token' => $token,
                'token_type' => 'Bearer'
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Terjadi kesalahan saat registrasi.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Login User
     *
     * Masuk ke sistem menggunakan email dan password untuk mendapatkan **Access Token**.
     * Token ini digunakan untuk mengakses endpoint yang dilindungi (Bearer Token).
     *
     * @bodyParam email string required Email yang terdaftar. Example: hrd@berlian.com
     * @bodyParam password string required Password akun. Example: password123
     *
     * @response 200 {
     * "status": "success",
     * "message": "Login berhasil",
     * "access_token": "2|AbCdEfGhIjKlMnOpQrStUvWxYz123456",
     * "token_type": "Bearer",
     * "user": {
     * "id": 1,
     * "name": "PT Berlian",
     * "email": "hrd@berlian.com",
     * "role": "perusahaan"
     * }
     * }
     * @response 401 {
     * "status": "error",
     * "message": "Login gagal, email atau password salah."
     * }
     */
    public function login(Request $request)
    {
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Login gagal, email atau password salah.'
            ], 401);
        }
        $user = User::where('email', $request->email)->firstOrFail();
        $token = $user->createToken('auth_token')->plainTextToken;
        $role = $user->getRoleNames()->first();
        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role
            ]
        ], 200);
    }

    /**
     * Logout User
     *
     * Keluar dari sistem dan menghapus token sesi yang sedang aktif.
     *
     * @authenticated
     * @response 200 {
     * "status": "success",
     * "message": "Logout berhasil"
     * }
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'status' => 'success',
            'message' => 'Logout berhasil'
        ]);
    }
}
