<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    /**
     * Menampilkan daftar peminjaman.
     */
    public function index()
    {
        // Mengambil data peminjaman beserta anggota dan buku
        $loans = Loan::with(['member', 'book'])
            ->orderByDesc('id')
            ->paginate(10);

        return inertia('Loans/Index', [
            'loans' => $loans,
        ]);
    }

    /**
     * Menampilkan form peminjaman.
     */
    public function create()
    {
        // Mengambil semua anggota berdasarkan nama
        $members = Member::orderBy('nama')
            ->get(['id', 'nama', 'nis_nim']);

        // Mengambil buku yang stoknya masih tersedia
        $books = Book::where('stok', '>', 0)
            ->orderBy('judul')
            ->get(['id', 'judul', 'stok']);

        return inertia('Loans/Create', [
            'members' => $members,
            'books' => $books,
        ]);
    }

    /**
     * Menyimpan transaksi peminjaman.
     */
    public function store(Request $request)
    {
        // 1. Validasi data peminjaman
        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'book_id' => 'required|exists:books,id',
        ], [
            'member_id.required' => 'Anggota wajib dipilih.',
            'member_id.exists' => 'Anggota yang dipilih tidak ditemukan.',
            'book_id.required' => 'Buku wajib dipilih.',
            'book_id.exists' => 'Buku yang dipilih tidak ditemukan.',
        ]);

        // 2. Memastikan buku tersedia
        DB::transaction(function () use ($validated) {

            // Mengunci baris buku selama transaksi berlangsung
            $book = Book::where('id', $validated['book_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // Memeriksa stok buku
            if ($book->stok < 1) {
                throw new \RuntimeException(
                    'Stok buku ini sudah habis. Silakan pilih buku lain.'
                );
            }

            // 3. Menyimpan data peminjaman
            Loan::create([
                'member_id' => $validated['member_id'],
                'book_id' => $validated['book_id'],
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()
                    ->addDays(7)
                    ->toDateString(),
                'status' => 'dipinjam',
            ]);

            // 4. Mengurangi stok buku sebanyak 1
            $book->decrement('stok');
        });

        // 5. Kembali ke halaman daftar peminjaman
        return redirect()
            ->route('loans.index')
            ->with(
                'success',
                'Peminjaman berhasil disimpan. Stok buku berkurang 1.'
            );
    }
}
