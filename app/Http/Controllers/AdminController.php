<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    public function getUser()
    {
        $users = User::all();
        return response()->json($users);
    }

    public function getBarang()
    {
        $barangs = Barang::all();
        // modify image path to full url
        $barangs->map(function ($barang) {
            if ($barang->image) {
                $barang->image = url('storage/images/' . $barang->image);
            }
            return $barang;
        });
        return response()->json($barangs);
    }

    public function insertBarang(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_barang' => 'required|string',
            'deskripsi' => 'nullable|string',
            'harga' => 'required|numeric',
            'stok' => 'required|integer',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $imageName = null;
        if ($request->hasFile('image')) {
            $imageName = time() . '.' . $request->image->extension();
            $request->image->storeAs('images', $imageName, 'public');
        }

        $barang = Barang::create([
            'nama_barang' => $request->nama_barang,
            'deskripsi' => $request->deskripsi,
            'harga' => $request->harga,
            'stok' => $request->stok,
            'image' => $imageName,
        ]);

        return response()->json([
            'message' => 'Barang inserted successfully',
            'data' => $barang
        ], 201);
    }

    public function updateBarang(Request $request, $id)
    {
        $barang = Barang::find($id);

        if (!$barang) {
            return response()->json(['message' => 'Barang not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama_barang' => 'required|string',
            'deskripsi' => 'nullable|string',
            'harga' => 'required|numeric',
            'stok' => 'required|integer',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $imageName = $barang->image;
        if ($request->hasFile('image')) {
            if ($imageName) {
                Storage::disk('public')->delete('images/' . $imageName);
            }
            $imageName = time() . '.' . $request->image->extension();
            $request->image->storeAs('images', $imageName, 'public');
        }

        $barang->update([
            'nama_barang' => $request->nama_barang,
            'deskripsi' => $request->deskripsi,
            'harga' => $request->harga,
            'stok' => $request->stok,
            'image' => $imageName,
        ]);

        return response()->json([
            'message' => 'Barang updated successfully',
            'data' => $barang
        ]);
    }
}
