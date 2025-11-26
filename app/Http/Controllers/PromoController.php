<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PromoExport;
use Yajra\DataTables\Facades\DataTables;

class PromoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $promos = Promo::all();
        return view('staff.promo.index', compact('promos'));
    }

    public function datatables(Request $request)
    {
        $promos = Promo::query();
        return DataTables::of($promos)
        ->addIndexColumn()
        ->editColumn('discount', function($promo) {
            if($promo['type'] == 'rupiah') {
                return '<small class="badge badge-primary">Rp '. number_format($promo['discount'], 0, ',', '.') .'</small>';
            } else {
                return '<small class="badge badge-primary">'. $promo['discount'] .' %</small>';
            }
        })
        ->addColumn('btnActions', function($promo) {
            $btnEdit = '<a href="'. route('staff.promos.edit', $promo ['id'] ).'" class="btn btn-secondary">Edit</a>';
            $btnDelete = '<form action="'. route('staff.promos.delete', $promo['id']) .'" method="POST">' .
                            csrf_field() .
                            method_field('DELETE') .'
                            <button     ="submit" class="btn btn-danger">Hapus</button>
                        </form>';

        return '<div class="d-flex gap-2">'. $btnEdit . $btnDelete . '</div>';
        })
        ->rawColumns(['discount', 'btnActions'])
        ->make(true);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('staff.promo.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $rules = [
            'promo_code' => 'required',
            'type'       => 'required|in:percent,rupiah',
        ];

        // Kondisi validasi discount
        if ($request->input('type') == 'percent') {
            $rules['discount'] = 'required|numeric|max:100';
        } elseif ($request->input('type') == 'rupiah') {
            $rules['discount'] = 'required|numeric|min:1000';
        }


        $messages = [
            'promo_code.required' => 'Kode Promo harus diisi',
            'type.required'       => 'Tipe Promo harus diisi',
            'discount.required'   => 'Diskon harus diisi',
            'discount.numeric'    => 'Diskon harus berupa angka',
            'discount.min'        => $request->input('type') == 'percent'
                                    ? 'Diskon persen minimal 100%'
                                    : 'Diskon rupiah minimal Rp1.000',
            'discount.max'        => 'Diskon persen tidak boleh lebih dari 100%',
        ];

        $validated = $request->validate($rules, $messages);

        $promo = Promo::create([
            'promo_code' => $validated['promo_code'],
            'type'       => $validated['type'],
            'discount'   => $validated['discount'],
            'actived'    => 1
        ]);
        $createData = $promo;
        if ($createData) {
            return redirect()->route('staff.promos.index')->with('succes', 'Berhasil menambah promo');
        } else {
            return redirect()->back()->with('error', 'Login gagal silahkan coba lagi');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Promo $promo)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $promos = Promo::find($id);
        return view('staff.promo.edit', compact('promos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'promo_code' => 'required',
            'type' => 'required',
            'discount' => 'required'
        ], [
            'promo_code.required' => 'Kode Promo Harus Diisi',
            'type.required' => 'Tipe Promo Harus Diisi',
            'discount.required' => 'Diskon Harus Diisi'
        ]);
        $updateData = Promo::where('id', $id)->update([
            'promo_code' => $request->promo_code,
            'type' => $request->input('type'),
            'discount' => $request->discount,
            'actived' => 1
        ]);
        if ($updateData) {
            return redirect()->route('staff.promos.index')->with('succes', 'Berhasil Mengubah romo');
        } else {
            return redirect()->back()->with('error', 'Login gagal silahkan coba lagi');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        Promo::where('id', $id)->delete();
        return redirect()->route('staff.promos.index')->with('success', 'Berhasil Menghapus Data Promo');
    }

    public function exportExcel()
    {
        $namafile = 'data-promo.xlsx';
        return Excel::download(new PromoExport, $namafile);
    }

    public function trash(){
        $promoTrash = Promo::onlyTrashed()->get();
        return view('staff.promo.trash', compact('promoTrash'));
    }

    public function restore($id){
        $promo = Promo::onlyTrashed()->find($id);
        $promo->restore();
        return redirect()->route('staff.promos.index')->with('success', 'Data Berhasil Dikembalikan');
    }

    public function deletePermanent($id){
        $promo = Promo::onlyTrashed()->find($id);
        $promo->forceDelete();
        return redirect()->back()->with('success', 'Data Berhasil Dihapus Permanen');
    }
}
