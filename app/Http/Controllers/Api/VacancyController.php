<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\vacancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * @group Manajemen Lowongan (Vacancy)
 *
 * API untuk mengatur data lowongan pekerjaan.
 * Hanya User dengan role 'perusahaan' yang bisa melakukan Create, Update, Delete, dan Close.
 */
class VacancyController extends Controller
{
    /**
     * Lihat Daftar Lowongan
     *
     * Menampilkan daftar lowongan.
     * - Jika **Freelancer**: Hanya melihat lowongan yang statusnya 'published'.
     * - Jika **Perusahaan**: Melihat semua lowongan milik sendiri (draft, published, closed).
     *
     * @authenticated
     * @response {
     * "status": "success",
     * "message": "Daftar lowongan tersedia",
     * "data": [
     * {
     * "id": 1,
     * "vacancy_code": "VACANCY20231001",
     * "judul": "Senior Laravel Developer",
     * "status": "published",
     * "perusahaan": {
     * "id": 5,
     * "name": "PT Berlian",
     * "email": "hrd@berlian.com"
     * }
     * }
     * ]
     * }
     */
    public function index()
    {
        $user = Auth::user();
        if ($user->hasRole('perusahaan')) {
            $perusahaan = $user->vacancy()->latest()->get();
            $message = 'Daftar lowongan perusahaan Anda';
        } else {
            $perusahaan = vacancy::with('perusahaan:id,name,email')
                ->where('status', 'published')
                ->latest()
                ->get();
            $message = 'Daftar lowongan tersedia';
        }

        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $perusahaan
        ]);
    }

    /**
     * Lihat Detail Lowongan
     *
     * Mengambil detail satu lowongan berdasarkan kode unik.
     * Lowongan status 'draft' hanya bisa dilihat oleh pemiliknya.
     *
     * @authenticated
     * @urlParam code string required Kode unik lowongan. Example: VACANCY20231001
     * @response {
     * "status": "success",
     * "data": {
     * "id": 1,
     * "vacancy_code": "VACANCY20231001",
     * "judul": "Senior Laravel Developer",
     * "deskripsi": "Job deskripsi lengkap...",
     * "requirement": "PHP, MySQL",
     * "status": "published",
     * "perusahaan": {
     * "id": 5,
     * "name": "PT Berlian"
     * }
     * }
     * }
     */
    public function show($code)
    {
        $vacancy = vacancy::with('perusahaan:id,name,email')
                    ->where('vacancy_code', $code)
                    ->first();

        if (!$vacancy) {
            return response()->json(['message' => 'Lowongan tidak ditemukan'], 404);
        }

        $user = Auth::user();
        if ($vacancy->status === 'draft') {
            if ($vacancy->perusahaan_id !== $user->id) {
                return response()->json([
                    'message' => 'forbidden data.'
                ], 403);
            }
        }
        return response()->json([
            'status' => 'success',
            'data' => $vacancy
        ]);
    }

    /**
     * Update Lowongan
     *
     * Mengubah data lowongan yang sudah ada.
     * **Syarat:** Hanya bisa dilakukan oleh pemilik lowongan DAN status lowongan masih **'draft'**.
     *
     * @authenticated
     * @urlParam code string required Kode unik lowongan. Example: VACANCY20231001
     * @bodyParam judul string required Judul pekerjaan. Example: Senior Backend Developer (Updated)
     * @bodyParam deskripsi string required Deskripsi pekerjaan. Example: Update deskripsi baru.
     * @bodyParam requirement string required Syarat keahlian. Example: PHP 8.1, AWS.
     * @bodyParam status string Status lowongan (draft/published). Example: published
     * @response {
     * "status": "success",
     * "message": "Lowongan berhasil diperbarui",
     * "data": {
     * "vacancy_code": "VACANCY20231001",
     * "judul": "Senior Backend Developer (Updated)",
     * "status": "published"
     * }
     * }
     */
    public function update(Request $request, $code)
    {

        $vacancy = vacancy::where('vacancy_code', $code)->first();

        if (!$vacancy) {
            return response()->json(['message' => 'Lowongan tidak ditemukan'], 404);
        }

        $user = Auth::user();

        if ($vacancy->perusahaan_id !== $user->id) {
            return response()->json(['message' => 'Forbidden Data.'], 403);
        }

        if ($vacancy->status !== 'draft') {
            return response()->json([
                'message' => 'Lowongan yang sudah dipublish tidak dapat diubah. Silakan hubungi admin jika mendesak.'
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'requirement' => 'required|string',
            'status' => 'in:draft,published'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        DB::beginTransaction();

        try {
            $vacancy->update([
                'judul' => $request->judul,
                'deskripsi' => $request->deskripsi,
                'requirement' => $request->requirement,
                'status' => $request->status ?? 'draft',
            ]);
            DB::commit();
            return response()->json([
                'status' => 'success',
                'message' => 'Lowongan berhasil diperbarui',
                'data' => $vacancy
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Buat Lowongan Baru
     *
     * Endpoint ini digunakan oleh perusahaan untuk memposting lowongan baru.
     * Kode lowongan akan digenerate otomatis oleh sistem.
     *
     * @authenticated
     * @bodyParam judul string required Judul pekerjaan. Example: Senior Laravel Developer
     * @bodyParam deskripsi string required Penjelasan detail pekerjaan. Example: Mampu membangun REST API.
     * @bodyParam requirement string required Syarat keahlian. Example: PHP 8, MySQL.
     * @bodyParam status string Status awal lowongan (draft/published). Example: published
     * @response 201 {
     * "status": "success",
     * "message": "Lowongan berhasil dibuat",
     * "data": {
     * "id": 1,
     * "vacancy_code": "VACANCY20231001",
     * "judul": "Senior Laravel Developer",
     * "status": "published"
     * }
     * }
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'requirement' => 'required|string',
            'status' => 'in:draft,published'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $user = Auth::user();
        $code = $this->generate_vacancy_code($user->id);
        DB::beginTransaction();
        try {
            DB::commit();
            $user = Auth::user();
            $vacancy = vacancy::create([
                'perusahaan_id' => $user->id,
                'vacancy_code' => $code,
                'judul' => $request->judul,
                'deskripsi' => $request->deskripsi,
                'requirement' => $request->requirement,
                'status' => $request->status ?? 'draft',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Lowongan berhasil dibuat',
                'data' => $vacancy
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }


    /**
     * Hapus Lowongan
     *
     * Menghapus lowongan secara permanen.
     * **Syarat:** Hanya bisa dilakukan oleh pemilik lowongan DAN status lowongan masih **'draft'**.
     *
     * @authenticated
     * @urlParam code string required Kode unik lowongan. Example: VACANCY20231001
     * @response {
     * "status": "success",
     * "message": "Lowongan berhasil dihapus permanen."
     * }
     */
    public function destroy($code)
    {
        $vacancy = vacancy::where('vacancy_code', $code)->first();

        if (!$vacancy) {
            return response()->json(['message' => 'Lowongan tidak ditemukan'], 404);
        }

        $user = Auth::user();

        if ($vacancy->perusahaan_id !== $user->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses.'], 403);
        }

        if ($vacancy->status !== 'draft') {
            return response()->json([
                'message' => 'Lowongan yang sudah dipublish tidak dapat dihapus.'
            ], 400);
        }

        $vacancy->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Lowongan berhasil dihapus permanen.'
        ]);
    }

    /**
     * Tutup Lowongan (Close)
     *
     * Mengubah status lowongan menjadi 'closed'.
     * Freelancer tidak akan bisa melamar pada lowongan yang sudah ditutup.
     *
     * @authenticated
     * @urlParam code string required Kode unik lowongan. Example: VACANCY20231001
     * @response {
     * "status": "success",
     * "message": "Lowongan berhasil ditutup. Pelamar tidak bisa mengirim lamaran baru.",
     * "data": {
     * "vacancy_code": "VACANCY20231001",
     * "status": "closed"
     * }
     * }
     */
    public function close($code)
    {
        $vacancy = vacancy::where('vacancy_code', $code)->first();
        if (!$vacancy) {
            return response()->json(['message' => 'Lowongan tidak ditemukan'], 404);
        }
        $user = Auth::user();
        if ($vacancy->perusahaan_id !== $user->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses.'], 403);
        }
        if ($vacancy->status === 'closed') {
            return response()->json(['message' => 'Lowongan ini sudah ditutup sebelumnya.'], 400);
        }
        DB::beginTransaction();
        try {
            DB::commit();
            $vacancy->update(['status' => 'closed']);
            return response()->json([
                'status' => 'success',
                'message' => 'Lowongan berhasil ditutup. Pelamar tidak bisa mengirim lamaran baru.',
                'data' => $vacancy
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    private function generate_vacancy_code($perusahaan_id)
    {
        $year = date('Y');
        $count = vacancy::where('perusahaan_id', $perusahaan_id)->count();
        $sequence = $count + 1;
        $sequence_padded = str_pad($sequence, 3, '0', STR_PAD_LEFT);
        return "VACANCY{$year}{$perusahaan_id}{$sequence_padded}";
    }
}
