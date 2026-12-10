<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Warga;
use Illuminate\Http\Request;

class WargaController extends Controller
{
    public function index(Request $request)
    {
        $query = Warga::query();

        if ($request->filled('search')) {
            $query->where('nama', 'like', '%' . $request->search . '%')
                  ->orWhere('nik', 'like', '%' . $request->search . '%');
        }

        return response()->json($query->latest()->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'nik' => 'required|digits:16|unique:wargas',
            'alamat' => 'required|string',
            'rt' => 'required|string|max:3',
            'rw' => 'required|string|max:3',
            'no_hp' => 'nullable|string|max:20',
        ]);

        return response()->json(Warga::create($data), 201);
    }

    public function show(Warga $warga)
    {
        return response()->json($warga);
    }

    public function update(Request $request, Warga $warga)
    {
        $data = $request->validate([
            'nama' => 'sometimes|required|string|max:255',
            'nik' => 'sometimes|required|digits:16|unique:wargas,nik,' . $warga->id,
            'alamat' => 'sometimes|required|string',
            'rt' => 'sometimes|required|string|max:3',
            'rw' => 'sometimes|required|string|max:3',
            'no_hp' => 'nullable|string|max:20',
        ]);

        $warga->update($data);

        return response()->json($warga);
    }

    public function destroy(Warga $warga)
    {
        $warga->delete();

        return response()->json(['message' => 'Data warga dihapus']);
    }
}