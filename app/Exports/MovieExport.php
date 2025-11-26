<?php

namespace App\Exports;

use App\Models\Movie;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
// class laravel untuk memanipulasi date time
use Carbon\Carbon;

class MovieExport implements FromCollection, WithHeadings, WithMapping
{
    // membuat properti untuk no urutan data
    private $key = 0;
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        // memanggil data yang akan di muncul kan di excel
        return Movie::all();
    }

    // menentukan header data
    public function headings(): array
    {
        return ['No', 'Judul Film', 'Durasi', 'Genre', 'Sutradara', 'Usia Minimal', 'Poster', 'Sinopsis'];
    }

    // menentukan isi data
    public function map($movie): array
    {
        return [
            //menambahkan sebanyak 1 setiap data dari $key=0 diatas
            ++$this->key,
            $movie->title,
            //format 1jam 30 menit dari data asal 1:30:00
            // parse() : mengambil data tanggal/ jam yang akan di manipulasi
            // format() : menentukan format tanggal/jam
            Carbon::parse($movie->duration)->format("H") . " Jam " . Carbon::parse($movie->duration)->format('i') . " Menit",
            $movie->genre,
            $movie->director,
            // format : usia -> 17+
            $movie->age_rating . "+",
            // asset() : link untuk melihat gambar
            asset('storage/') . "/" . $movie->poster,
            $movie->description
        ];
    }
}
