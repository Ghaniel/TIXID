<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Cinema;
use App\Models\Movie;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ScheduleExport;
use Yajra\DataTables\Facades\DataTables;

class ScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $cinemas = Cinema::all();
        $movies = Movie::all();

        // karena cinema_id dan movie_id di db hanya berupa angka, untuk mengambil detail relasi gunakan eloquent with()
        //with() : mengambil detail data relasi, diambil dari mana fungsi relasi di model
        $schedules = Schedule::with(['cinema', 'movie'])->get();

        return view('staff.schedule.index', compact('cinemas', 'movies', 'schedules'));
    }

    public function datatables(Request $request)
    {
        $schedules = Schedule::with(['cinema', 'movie'])->get();
        return DataTables::of($schedules)
        ->addIndexColumn()
        ->addColumn('cinemaName', function($schedule) {
            return $schedule->cinema->name;
        })
        ->addColumn('movieTitle', function($schedule) {
            return $schedule->movie->title;
        })
        ->addColumn('priceFormatted', function($schedule) {
            return 'Rp ' . number_format($schedule->price, 0, ',', '.');
        })
        ->addColumn('hoursList', function($schedule) {
            $hours = '<ul>';
            foreach($schedule->hours as $hour) {
                $hours .= '<li>' . date('H:i', strtotime($hour)) . '</li>';
            }
            $hours .= '</ul>';
            return $hours;
        })
        ->addColumn('btnActions', function($schedule) {
            $btnEdit = '<a href="'. route('staff.schedules.edit', $schedule['id'] ).'" class="btn btn-secondary">Edit</a>';
            $btnDelete = '<form action="'. route('staff.schedules.delete', $schedule['id']) .'" method="POST">' .
                            csrf_field() .
                            method_field('DELETE') .'
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>';

        return '<div class="d-flex gap-2">'. $btnEdit . $btnDelete . '</div>';
        })
        ->rawColumns(['cinemaName', 'movieTitle', 'priceFormatted', 'hoursList', 'btnActions'])
        ->make(true);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'cinema_id' => 'required',
            'movie_id' => 'required',
            'price' => 'required|numeric',
            // karena hours array, yang di validasi isi array nya (tanda .) dan di validasi semua isi item array(tanda *)
            'hours.*' => 'required|date_format:H:i'
        ],[
            'cinema_id.required' => 'Bioskop wajib diisi',
            'movie_id.required' => 'Film wajib diisi',
            'price.required' => 'Harga wajib diisi',
            'price.numeric' => 'Harga wajib berupa angka',
            'hours.*.required' => 'Jam wajib diisi',
            'hours.*.date_format' => 'Jam wajib berformat jam:menit (H:i)',
        ]);

        // pengecekean apakah ada bioskop dan film yang di pilih sekarang di db nya kelau ada ambil jam nya
        $hours = Schedule::where('cinema_id', $request->cinema_id)->where('movie_id', $request->movie_id)->value('hours');
        // jika sudah ada data dengan bioskop dan film yang sama maka ambil data jam tersebut, jika tidak buat array kosong
        $hoursBefore = $hours ??[];
        // gabungkan array jam sebelumnya dengan array jam yang baru ditambahkan
        $mergeHours = array_merge($hoursBefore, $request->hours);
        // jika ada jam duplikat ambil salah satu
        // gunakan data ini untuk disimpan di db
        $newHours = array_unique($mergeHours);

        // update or create : mengubah jika sudah ada, menambahkan hika belum ada
        $createData = Schedule::updateOrCreate([
            // arrray pertama acuan pencarian data
            'cinema_id' => $request->cinema_id,
            'movie_id' => $request->movie_id,
        ],[
            // array kedua data yang akan di simpan
            'price' => $request->price,
            'hours' => $newHours,
        ]);
        if($createData) {
            return redirect()->route('staff.schedules.index')->with('success', 'Jadwal berhasil ditambahkan');
        } else {
            return redirect()->back()->with('error', 'Jadwal gagal ditambahkan');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Schedule $schedule)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Schedule $schedule, $id)
    {
        $schedule = Schedule::where('id', $id)->with(['cinema', 'movie'])->first();
        return view('staff.schedule.edit', compact('schedule'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Schedule $schedule, $id)
    {
        $request->validate([
            'price' => 'required|numeric',
            'hours.*' => 'required|date_format:H:i'
        ],[
            'price.required' => 'Harga wajib diisi',
            'price.numeric' => 'Harga wajib berupa angka',
            'hours.*.required' => 'Jam wajib diisi',
            'hours.*.date_format' => 'Jam wajib berformat jam:menit (H:i)',
        ]);

        $updateData = Schedule::where('id', $id)->update([
            'price' => $request->price,
            'hours' => $request->hours
        ]);

        if($updateData) {
            return redirect()->route('staff.schedules.index')->with('success', 'Data Berhasil Diubah');
        } else {
            return redirect()->back()->with('error', 'Data Gagal Diubah');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Schedule $schedule, $id)
    {
        Schedule::where('id', $id)->delete();
        return redirect()->route('staff.schedules.index')->with('success', 'Data Berhasil Dihapus');
    }

    public function trash()
    {
        $scheduleTrash = Schedule::with(['cinema', 'movie'])->onlyTrashed()->get();
        return view('staff.schedule.trash', compact('scheduleTrash'));
    }

    public function restore($id)
    {
        $schedule = Schedule::onlyTrashed()->find($id);
        $schedule->restore();
        return redirect()->route('staff.schedules.index')->with('success', 'Data Berhasil Dikembalikan');
    }

    public function deletePermanent($id)
    {
        $schedule = Schedule::onlyTrashed()->find($id);
        $schedule->forceDelete();
        return redirect()->back()->with('success', 'Data Berhasil Dihapus Permanen');
    }

    public function exportExcel()
    {
        $namafile = 'data-jadwal-tayang.xlsx';
        return Excel::download(new ScheduleExport, $namafile);
    }
}
