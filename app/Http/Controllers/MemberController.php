<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class MemberController extends Controller
{
    // 1. Daftar anggota
    public function index(Request $request)
    {
        $members = Member::when($request->filled('search'), function ($query) use ($request) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nis_nim', 'like', "%{$search}%");
            });
        })
        ->latest()
        ->paginate(10)
        ->withQueryString();

        return Inertia::render('Members/Index', [
            'members' => $members,
            'search' => $request->search,
        ]);
    }

    // 2. AJAX pencarian anggota
    public function search(Request $request)
    {
        $kataKunci = $request->query('q', '');

        $members = Member::where(function ($query) use ($kataKunci) {
            $query->where('nama', 'like', "%{$kataKunci}%")
                ->orWhere('nis_nim', 'like', "%{$kataKunci}%");
        })
        ->latest()
        ->limit(10)
        ->get(['id', 'nama', 'nis_nim', 'no_hp', 'foto']);

        return response()->json($members);
    }

    // 3. Validasi NIS/NIM realtime
    public function cekNis(Request $request)
    {
        $nisNim = $request->query('nis_nim', '');
        $abaikanId = $request->query('abaikan');

        $sudahDipakai = false;

        if ($nisNim !== '') {
            $sudahDipakai = Member::where('nis_nim', $nisNim)
                ->when($abaikanId, function ($query, $id) {
                    $query->where('id', '!=', $id);
                })
                ->exists();
        }

        return response()->json([
            'tersedia' => !$sudahDipakai,
        ]);
    }

    // 4. Form tambah anggota
    public function create()
    {
        return Inertia::render('Members/Create');
    }

    // 5. Simpan anggota
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nis_nim' => 'required|string|max:50|unique:members,nis_nim',
            'no_hp' => 'nullable|string|max:20',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')
                ->store('members', 'public');
        }

        Member::create($validated);

        return redirect()
            ->route('members.index')
            ->with('success', 'Anggota berhasil ditambahkan.');
    }

    // 6. Detail anggota
    public function show(Member $member)
    {
        return Inertia::render('Members/Show', [
            'member' => $member,
        ]);
    }

    // 7. Form edit anggota
    public function edit(Member $member)
    {
        return Inertia::render('Members/Edit', [
            'member' => $member,
        ]);
    }

    // 8. Update anggota
    public function update(Request $request, Member $member)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nis_nim' => 'required|string|max:50|unique:members,nis_nim,' . $member->id,
            'no_hp' => 'nullable|string|max:20',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            if ($member->foto) {
                Storage::disk('public')->delete($member->foto);
            }

            $validated['foto'] = $request->file('foto')
                ->store('members', 'public');
        }

        $member->update($validated);

        return redirect()
            ->route('members.index')
            ->with('success', 'Data anggota berhasil diperbarui.');
    }

    // 9. Hapus anggota
    public function destroy(Member $member)
    {
        if ($member->foto) {
            Storage::disk('public')->delete($member->foto);
        }

        $member->delete();

        return redirect()
            ->route('members.index')
            ->with('success', 'Anggota berhasil dihapus.');
    }
}
