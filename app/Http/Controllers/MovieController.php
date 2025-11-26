<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\MovieExport;
use Yajra\DataTables\Facades\DataTables;

class MovieController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $movies = Movie::all();
        return view('admin.movie.index', compact('movies'));
    }

    public function datatables(Request $request)
    {
        // jika data yang diambil tidak ada relassi gunakan query(), jika ada relasi gunakan with([]) : Movie::with(['schedules])
        // querry() : menyiapkan query eloquent model untuk dipake di datatables
        $movies = Movie::query();
        // of() : mengambil query eloquent model yang akan di proses datanya
        return DataTables::of($movies)
        // memunculkan angka 1-dst di table
        ->addIndexColumn()
        // addColumn('', function) : membuat columnn, menyajikan data selain data asli dari db
        ->addColumn('imgPoster', function($movie) {
            $imgUrl = asset('storage/' . $movie['poster']);
            return '<img src="' . $imgUrl . '" width="120">';
        })
        ->addColumn('activeBadge', function($movie) {
            if($movie->actived == 1) {
                return '<span class="badge bg-success">Aktif</span>';
            } else {
                return '<span class="badge bg-danger">Non Aktif</span>';
            }
        })
        ->addColumn('btnActions', function($movie) {
            $btnDetail = '<button class="btn btn-primary me-1" onclick=\'showModal('. json_encode($movie) .')\'>Detail</button>';
            $btnEdit = '<a href="'. route('admin.movies.edit', $movie ['id'] ).'" class="btn btn-secondary">Edit</a>';
            $btnDelete = '<form action="'. route('admin.movies.delete', $movie['id']) .'" method="POST">' .
                            csrf_field() .
                            method_field('DELETE') .'
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>';

        if ($movie['actived'] == 1){
            $btnNonAktif = '<form action="'. route('admin.movies.nonaktif', $movie['id']) .'" method="POST">' .
                            csrf_field() .
                            method_field('PATCH') .'
                            <button type="submit" class="btn btn-warning">Non-AKtif</button>
                        </form>';
        } else{
            $btnNonAktif = '';
        }

        return '<div class="d-flex gap-2">'. $btnDetail . $btnEdit . $btnDelete . $btnNonAktif . '</div>';
        })
        // daftarkan nama dari addColumn untuk dipanggil di JS datatables nya
        ->rawColumns(['imgPoster', 'activeBadge', 'btnActions'])
        // ubah query jadi json agar bisa dibaca JS datatables
        ->make(true);
    }

    public function home()
    {
        // where() : mencari data dengan format yang digunakan adalah where
        // ('field', 'operator', 'value')
        // get() : mengambil semua data dari hasil filter
        // first() : mengambil satu data dari hasil filter
        // paginate() : membagi data menjadi beberapa halaman
        // orderBy('') : mengurutkan data dengan format orderBy('field', 'type')
        // type asc : mengurutkan dari a sampai z atau dari 0-9 terlama ke terbaru
        // type desc : mengurutkan dari z sampai a atau dari 9-0 terbaru ke terlama
        // limit() : membatasi jumlah data yang diambil limit(angka)
        $movies = Movie::where('actived', 1)->orderBy('created_at', 'desc')->limit(4)->get();
        return view('home', compact('movies'));
    }

    public function homeMovies(Request $request)
    {
        // pengambilan data dari input form search
        // name input
        $nameMovie = $request->search_movie;
        // jika nameMovie (input search diisi, tidak kosong)
        if ($nameMovie != "") {
            // like : mencari data yang mirip/ mengandung teks yang diminta
            // % depan : mencari kata belakang, % belakang mencari kata depan, % depan belakang mencari dari kata depan belakang
            $movies = Movie::where('title', 'LIKE', '%'.$nameMovie.'%')->where('actived', 1)->orderBy('created_at', 'DESC')->get();
        } else {
            $movies = Movie::where('actived', 1)->orderBy('created_at', 'desc')->get();
        }

        return view('movies', compact('movies'));
    }

    public function movieSchedule($movie_id, Request $request)
    {
        // mengambil ? bisa dengan Requst $request
        $sortirHarga = $request->sortirHarga;

        if($sortirHarga) {
            // with(['namarelasi' => function($q) (...)]) : melakukan filter di relasi
            $movie = Movie::where('id', $movie_id)->with(['schedules' => function($q)
            use ($sortirHarga) {
                // $q mewakilkan querryy yang artinya model schedule
                // karena $sortirHarga ada di luar function($q) jadi import pake use()
                $q->orderBy('price', $sortirHarga);
            }, 'schedules.cinema'])->first();
        } else {
            $movie = Movie::where('id', $movie_id)->with('schedules', 'schedules.cinema')->first();
        }

        $sortirAlfabet = $request->sortirAlfabet;

        if($sortirAlfabet == 'ASC') {
            // karena alfabet dari nama di cinema, cinema di 'schedules.cinema' (cinema relasi ke dua) jadi gunakan collection untuk urutkannya
            // $movie -> schedules : mengambil dari $movie diatas bagian data schedules nya
            $movie->schedules = $movie->schedules->sortBy(function($schedule) {
                // sortBy : mengurutkan collection (hasil pengambilan data) secara ASC
                // diurutkan berdasarkan dara di return (data nama dari cinema, cinema dari relasi schedule)
                return $schedule->cinema->name;
            })->values(); //ambil ulang data dari hasil sortir
        } elseif($sortirAlfabet == 'DESC') {
            $movie->schedules = $movie->schedules->sortByDesc(function($schedule) {
                // sortbyDesc : mengurutkan collection (hasil pengambilan data) secara DESC
                return $schedule->cinema->name;
            })->values();
        }

        // karena cinema relasi adanya di schedule, jadi with nya schedules.cinema (pake titik)
        // ambil satu film : first()
        return view('schedule.detail-film', compact('movie'));

    }

    public function nonAktif($id)
    {
        Movie::where('id', $id)->update([
            'actived' => 0
        ]);
        return redirect()->route('admin.movies.index')->with('success', 'Berhasil MeNon-aktifkan Film!');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.movie.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // dd() : pengecekan data
        // $request->all() : mengambil semua data dari request
        // dd($request->all());
        $request->validate([
            'title' => 'required',
            'duration' => 'required',
            'genre' => 'required',
            'director' => 'required',
            'age_rating' => 'required',
            // mimes : jenis file yang diizinkan
            'poster' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg',
            'description' => 'required|min:10'
        ], [
            'title.required' => 'Judul wajib diisi',
            'duration.required' => 'Durasi wajib diisi',
            'genre.required' => 'Genre wajib diisi',
            'director.required' => 'Sutradara wajib diisi',
            'age_rating.required' => 'Rating usia wajib diisi',
            'poster.mimes' => 'Format gambar harus jpeg, png, jpg, webp, atau svg',
            'description.required' => 'Deskripsi wajib diisi',
            'description.min' => 'Deskripsi minimal 10 karakter'
        ]);
        // ambil file dari input
        $poster = $request->file('poster');
        // buat nama file yang akan di simpan di folder public/storage
        // nama yang dibuat baru dan unik untuk menghhidari duplikasi nama file : <acak>-poster, jpg-contoh nama baru nya
        // getClientOriginalExtenxion() : mengambil ekstensi asli dari file yang diupload
        $namafile = rand(1,10) . '-poster.' . $poster->getClientOriginalExtension();
        // simpan file ke folder public/storage
        // storeAs : menyimpan file dengan nama tertentu
        // visibility('public/private') : disesuaikan boleh di tampilkan atau tidak
        $path = $poster->storeAs("poster", $namafile, "public");

        $createData = Movie::create([
            'title' => $request->title,
            'duration' => $request->duration,
            'genre' => $request->genre,
            'director' => $request->director,
            'age_rating' => $request->age_rating,
            // yang disimpan di db bukan filenya, hanya lokasi file di storeAs() -> $path
            'poster' => $path,
            'description' => $request->description,
            'actived' => 1
        ]);
        if($createData) {
            return redirect()->route('admin.movies.index')->with('success', 'Berhasil membuat data!');
        } else {
            return redirect()->back()->with('error', 'Gagal menambahkan data');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Movie $movie)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $movies = Movie::find($id);
        return view('admin.movie.edit', compact('movies'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'title' => 'required',
            'duration' => 'required',
            'genre' => 'required',
            'director' => 'required',
            'age_rating' => 'required',
            // mimes : jenis file yang diizinkan
            'poster' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg',
            'description' => 'required|min:10'
        ], [
            'title.required' => 'Judul wajib diisi',
            'duration.required' => 'Durasi wajib diisi',
            'genre.required' => 'Genre wajib diisi',
            'director.required' => 'Sutradara wajib diisi',
            'age_rating.required' => 'Rating usia wajib diisi',
            'poster.mimes' => 'Format gambar harus jpeg, png, jpg, webp, atau svg',
            'description.required' => 'Deskripsi wajib diisi',
            'description.min' => 'Deskripsi minimal 10 karakter'
        ]);
        // ambil data sebelumnya
        $movies = Movie::find($id);
        // jika ada file yang baru
        if($request->file('poster')) {
            // ambil lokasi poster lama : storage_path()
            $posterSebelumnya = storage_path('app/public/' . $movies->poster);
            // cek jika file ada di folder storage : file_exists()
            if(file_exists($posterSebelumnya)) {
                // hapus file lama : unlink()
                unlink($posterSebelumnya);
            }

            $poster = $request->file('poster');
            $namafile = rand(1,10) . '-poster.' . $poster->getClientOriginalExtension();
            $path = $poster->storeAs("poster", $namafile, "public");

        }

        $createData = Movie::where('id', $id)->update([
            'title' => $request->title,
            'duration' => $request->duration,
            'genre' => $request->genre,
            'director' => $request->director,
            'age_rating' => $request->age_rating,
            // ?? ternary : (if, jika ada ambil) ?? (else, jika ga ada gunakan yang disini)
            'poster' => $path ?? $movies['poster'],
            'description' => $request->description,
            'actived' => 1
        ]);
        if($createData) {
            return redirect()->route('admin.movies.index')->with('success', 'Data Berhasil Diubah!');
        } else {
            return redirect()->back()->with('error', 'Gagal Mengubah Data');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $schedule = Schedule::where('movie_id', $id)->count();
        if($schedule) {
            return redirect()->route('admin.movies.index')->with('error', 'Data Gagal di Hapus, karena memiliki data jadwal tayang');
        }


        Movie::where('id', $id)->delete();
        return redirect()->route('admin.movies.index')->with('success', 'Data Berhasil Dihapus!');
    }

    public function exportExcel()
    {
        // nama file yang akan di download
        $namafile = 'data-film.xlsx';
        // proses download
        return Excel::download(new MovieExport, $namafile);
    }

    public function chart() {
        $movieActive = Movie::where('actived', 1)->count();
        $movieNonActive = Movie::where('actived', 0)->count();
        // yang diperlukan jumlah data, gunakan count untuk menghitung nya
        $data = [$movieActive, $movieNonActive];
        return response()->json([
            'data' => $data
        ]);
    }

    public function trash()
    {
        $movieTrash = Movie::onlyTrashed()->get();
        return view('admin.movie.trash', compact('movieTrash'));
    }

    public function restore($id){
        $movie = Movie::onlyTrashed()->find($id);
        $movie->restore();
        return redirect()->route('admin.movies.index')->with('success', 'Data Berhasil Dikembalikan');
    }

    public function deletePermanent($id){
        $movie = Movie::onlyTrashed()->find($id);
        $movies = Movie::find($id);
        if($movies) {
            $posterSebelumnya = storage_path('app/public/' . $movies->poster);
            if(file_exists($posterSebelumnya)) {
                unlink($posterSebelumnya);
            }
        }
        $movie->forceDelete();
        return redirect()->back()->with('success', 'Data Berhasil Dihapus Permanen');
    }
}
