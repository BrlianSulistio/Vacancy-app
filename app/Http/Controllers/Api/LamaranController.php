<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\vacancy;
use App\Models\lamaran;
use Illuminate\Support\Facades\DB;

/**
 * @group Manajemen Lamaran
 *
 * API untuk mengatur proses pelamaran kerja.
 */
class LamaranController extends Controller
{
    /**
     * Lihat Daftar Lamaran
     *
     * Menampilkan daftar lamaran.
     * - **Perusahaan**: Melihat daftar kandidat yang melamar ke lowongan milik perusahaan tersebut.
     * - **Freelancer**: Melihat riwayat lamaran yang pernah dikirim.
     *
     * @authenticated
     * @response {
     * "status": "success",
     * "message": "Daftar kandidat pelamar masuk",
     * "data": [
     * {
     * "id": 1,
     * "lamaran_code": "LMR20232001",
     * "status": "pending",
     * "freelancer": {
     * "id": 2,
     * "name": "Budi Santoso",
     * "email": "budi@gmail.com"
     * },
     * "vacancy": {
     * "id": 10,
     * "judul": "Backend Developer"
     * }
     * }
     * ]
     * }
     */
    public function index()
    {
        $user = Auth::user();

        if ($user->hasRole('perusahaan')) {
            $lamaran = lamaran::with([
                    'vacancy',
                    'freelancer:id,name,email'
                ])
                ->whereHas('vacancy', function ($query) use ($user) {
                    $query->where('perusahaan_id', $user->id);
                })
                ->latest()
                ->get();

            $message = "Daftar kandidat pelamar masuk";
        } else {
            $lamaran = lamaran::with([
                    'vacancy.perusahaan:id,name'
                ])
                ->where('freelancer_id', $user->id)
                ->latest()
                ->get();
            $message = "Riwayat lamaran Anda";
        }

        return response()->json([
            'status'  => 'success',
            'message' => $message,
            'data'    => $lamaran
        ]);
    }

    /**
     * Kirim Lamaran (Apply)
     *
     * Freelancer mengirim lamaran baru ke sebuah lowongan.
     * Wajib menyertakan file CV (PDF/DOCX, Max 5MB).
     *
     * @authenticated
     * @bodyParam vacancy_id int required ID dari Lowongan yang ingin dilamar. Example: 1
     * @bodyParam cv_file file required File CV pelamar (PDF, DOC, DOCX). Max 5MB.
     * @response 201 {
     * "status": "success",
     * "message": "Lamaran berhasil dikirim!",
     * "data": {
     * "vacancies_id": 1,
     * "freelancer_id": 2,
     * "cv_path": "cv_uploads/hashname.pdf",
     * "lamaran_code": "LMR20232001",
     * "status": "pending",
     * "id": 5
     * }
     * }
     * @response 400 {
     * "message": "Anda sudah melamar posisi ini sebelumnya."
     * }
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'vacancy_id' => 'required|exists:vacancies,id',
            'cv_file'    => 'required|file|mimes:pdf,doc,docx|max:5048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = Auth::user();

        $vacancy = vacancy::where('id', $request->vacancy_id)->first();

        if (!$vacancy) {
            return response()->json(['message' => 'Lowongan tidak ditemukan.'], 404);
        }

        if ($vacancy->status !== 'published') {
            return response()->json([
                'message' => 'Lowongan ini tidak menerima lamaran (Status: ' . $vacancy->status . ')'
            ], 400);
        }

        $existingLamaran = lamaran::where('vacancies_id', $vacancy->id)
                                  ->where('freelancer_id', $user->id)
                                  ->exists();

        if ($existingLamaran) {
            return response()->json(['message' => 'Anda sudah melamar posisi ini sebelumnya.'], 400);
        }
        DB::beginTransaction();
        try {
            DB::commit();
            if ($request->hasFile('cv_file')) {
                $path = $request->file('cv_file')->store('cv_uploads', 'public');
            }
            $code = $this->generate_lamaran_code($user->id);
            $lamaran = lamaran::create([
                 'vacancies_id'  => $vacancy->id,
                 'freelancer_id' => $user->id,
                 'cv_path'       => $path,
                 'lamaran_code'  => $code,
                 'status'        => 'pending'
             ]);
            return response()->json([
                'status'  => 'success',
                'message' => 'Lamaran berhasil dikirim!',
                'data'    => $lamaran
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal mengirim lamaran: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Lihat Detail Lamaran
     *
     * Melihat detail satu lamaran spesifik berdasarkan Kode Lamaran.
     * Hanya bisa diakses oleh **Freelancer pelamar** atau **Perusahaan pemilik lowongan**.
     *
     * @authenticated
     * @urlParam code string required Kode unik lamaran. Example: LMR20232001
     * @response {
     * "status": "success",
     * "data": {
     * "id": 5,
     * "lamaran_code": "LMR20232001",
     * "status": "pending",
     * "cv_path": "cv_uploads/file.pdf",
     * "freelancer": { "id": 2, "name": "Budi" },
     * "vacancy": { "id": 1, "judul": "Web Dev" }
     * }
     * }
     */
    public function show($code)
    {
        $lamaran = lamaran::with(['vacancy', 'freelancer'])
                    ->where('lamaran_code', $code)
                    ->first();
        if (!$lamaran) {
            return response()->json(['message' => 'Data lamaran tidak ditemukan'], 404);
        }
        $user = Auth::user();
        if ($user->hasRole('perusahaan')) {
            $ownerId = $lamaran->vacancy->perusahaan_id;
            if ($ownerId !== $user->id) {
                return response()->json(['message' => 'Forbidden data.'], 403);
            }
        } else {
            if ($lamaran->freelancer_id !== $user->id) {
                return response()->json(['message' => 'Forbidden data.'], 403);
            }
        }
        return response()->json([
            'status' => 'success',
            'data' => $lamaran
        ]);
    }

    private function generate_lamaran_code($freelancer_id)
    {
        $year = date('Y');
        $count = lamaran::where('freelancer_id', $freelancer_id)->count();
        $sequence = $count + 1;
        $sequence_padded = str_pad($sequence, 3, '0', STR_PAD_LEFT);
        return "LMR{$year}{$freelancer_id}{$sequence_padded}";
    }
}
