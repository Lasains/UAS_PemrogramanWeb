<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Tampilkan dashboard warga beserta riwayat pengajuan suratnya.
     * Query hanya milik user yang sedang login (auth()->id()).
     * Eager load letterType untuk mencegah N+1 query.
     */
    public function index()
    {
        $letters = Letter::with('letterType')
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        return view('warga.dashboard', [
            'letters' => $letters,
        ]);
    }
}
