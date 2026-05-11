<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Transaksi;
use App\Models\DetailTransaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function getBarang()
    {
        $barangs = Barang::all();
        $barangs->map(function ($barang) {
            if ($barang->image) {
                $barang->image = url('storage/images/' . $barang->image);
            }
            return $barang;
        });
        return response()->json($barangs);
    }

    public function transaksi(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pesan' => 'required|array',
            'pesan.*.barang_id' => 'required|exists:barangs,id',
            'pesan.*.qty' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        DB::beginTransaction();

        try {
            $transaksi = Transaksi::create([
                'user_id' => auth('api')->user()->id,
                'total_harga' => 0,
            ]);

            $totalHarga = 0;

            foreach ($request->pesan as $pesanan) {
                $barang = Barang::find($pesanan['barang_id']);
                
                if ($barang->stok < $pesanan['qty']) {
                    return response()->json(['message' => 'Stok barang ' . $barang->nama_barang . ' tidak mencukupi'], 400);
                }

                $subtotal = $barang->harga * $pesanan['qty'];
                $totalHarga += $subtotal;

                DetailTransaksi::create([
                    'transaksi_id' => $transaksi->id,
                    'barang_id' => $barang->id,
                    'qty' => $pesanan['qty'],
                    'subtotal' => $subtotal,
                ]);

                $barang->stok -= $pesanan['qty'];
                $barang->save();
            }

            $transaksi->update(['total_harga' => $totalHarga]);

            DB::commit();

            return response()->json([
                'message' => 'Transaksi berhasil',
                'transaksi' => $transaksi->load('detailTransaksis.barang')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Transaksi gagal: ' . $e->getMessage()], 500);
        }
    }

    public function historyTrans()
    {
        $transaksi = Transaksi::with('detailTransaksis.barang')
            ->where('user_id', auth('api')->user()->id)
            ->get();
            
        return response()->json($transaksi);
    }
}
