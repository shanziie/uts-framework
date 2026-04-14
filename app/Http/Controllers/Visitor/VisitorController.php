<?php

namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Midtrans\Snap;
use Midtrans\Config;

class VisitorController extends Controller
{
    // =====================
    // PAGE
    // =====================
    public function index()
    {
        $makanan = DB::table('makanan')
            ->join('vendors', 'makanan.vendor_id', '=', 'vendors.id')
            ->select('makanan.*', 'vendors.nama_vendor')
            ->where('stok', '>', 0)
            ->get();

        $vendors = DB::table('vendors')->get();

        return view('dashboard.visitor.index', compact('makanan', 'vendors'));
    }

    // =====================
    // FILTER VENDOR
    // =====================
    public function filterMenu(Request $request)
    {
        $vendorId = $request->vendor_id;

        $query = DB::table('makanan')
            ->join('vendors', 'makanan.vendor_id', '=', 'vendors.id')
            ->select('makanan.*', 'vendors.nama_vendor')
            ->where('stok', '>', 0);

        if ($vendorId) {
            $query->where('makanan.vendor_id', $vendorId);
        }

        return response()->json($query->get());
    }

    // =====================
    // CHECKOUT (DB ORDER)
    // =====================
    public function checkout(Request $request)
    {
        $request->validate([
            'nama_pembeli' => 'required',
            'items' => 'required|array',
            'total' => 'required'
        ]);

        DB::beginTransaction();

        try {

            $pesananId = DB::table('pesanan')->insertGetId([
                'nama_pembeli' => $request->nama_pembeli,
                'total' => $request->total,
                'status' => 'pending',
                'created_at' => now()
            ]);

            foreach ($request->items as $item) {

                DB::table('pesanan_detail')->insert([
                    'pesanan_id' => $pesananId,
                    'makanan_id' => $item['makanan_id'],
                    'jumlah' => $item['jumlah'],
                    'subtotal' => $item['subtotal'],
                ]);

                DB::table('makanan')
                    ->where('id', $item['makanan_id'])
                    ->decrement('stok', $item['jumlah']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'order_id' => $pesananId,
                'total' => $request->total
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    // =====================
    // MIDTRANS SNAP
    // =====================
    public function payMidtrans($id)
    {
        try {
            $pesanan = DB::table('pesanan')->where('id', $id)->first();

            if (!$pesanan) {
                return response()->json(['error' => 'Pesanan tidak ditemukan'], 404);
            }

            $detail = DB::table('pesanan_detail')
                ->where('pesanan_id', $id)
                ->get();

            Config::$serverKey = config('midtrans.serverKey');
            Config::$isProduction = false;
            Config::$isSanitized = true;
            Config::$is3ds = true;

            $items = [];

            foreach ($detail as $d) {
                $m = DB::table('makanan')->where('id', $d->makanan_id)->first();

                $items[] = [
                    'id' => $m->id,
                    'price' => $m->harga,
                    'quantity' => $d->jumlah,
                    'name' => $m->nama
                ];
            }

            $snapToken = Snap::getSnapToken([
                'transaction_details' => [
                    // PERBAIKAN: Ditambah time() biar Order ID selalu beda dan unik!
                    'order_id' => 'ORDER-' . $id . '-' . time(), 
                    'gross_amount' => $pesanan->total
                ],
                'customer_details' => [
                    'first_name' => $pesanan->nama_pembeli
                ],
                'item_details' => $items
            ]);

            return response()->json([
                'token' => $snapToken
            ]);

        } catch (\Exception $e) {
            // PERBAIKAN: Tangkap error Midtrans jadikan JSON, biar gak error DOCTYPE!
            return response()->json(['error' => $e->getMessage()], 500); 
        }
    }

    // =====================
    // CALLBACK MIDTRANS
    // =====================
    public function midtransCallback(Request $request)
    {
        // Karena Order ID sekarang pakai time() di belakangnya, kita pisahkan ambil ID aslinya
        $orderIdParts = explode('-', $request->order_id);
        $id = $orderIdParts[1]; // Ambil angka ID aslinya

        DB::table('pesanan')
            ->where('id', $id)
            ->update([
                'status' => $request->transaction_status
            ]);

        return response()->json(['ok' => true]);
    }
}