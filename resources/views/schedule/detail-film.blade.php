@extends('templates.app')

@section('content')
    <div class="container pt-5">
        <div class="w-75 d-block m-auto">
            <div class="d-flex">
                <div style="width: 150px; height: 220px">
                    <img src="{{ asset('storage/' . $movie['poster']) }}" alt="Poster Film"
                        style="width: 100%; height: 100%; object-fit: cover;" class="w-100" />
                </div>
                <div class="ms-5 mt-4">
                    <h5>{{ $movie['title'] }}</h5>
                    <table>
                        <tr>
                            <td><b class="text-secondary">Genre</b></td>
                            <td class="px-3">:</td>
                            <td>{{ $movie['genre'] }}</td>
                        </tr>
                        <tr>
                            <td><b class="text-secondary">Durasi</b></td>
                            <td class="px-3">:</td>
                            <td>{{ $movie['duration'] }}</td>
                        </tr>
                        <tr>
                            <td><b class="text-secondary">Sutradara</b></td>
                            <td class="px-3">:</td>
                            <td>{{ $movie['director'] }}</td>
                        </tr>
                        <tr>
                            <td><b class="text-secondary">Rating Usia</b></td>
                            <td class="px-3">:</td>
                            <td><span class="badge badge-warning">{{ $movie['age_rating'] }}+</span></td>
                        </tr>
                        <tr>
                            <td><b class="text-secondary">Sinopsis</b></td>
                            <td class="px-3">:</td>
                            <td>{{ $movie['description'] }}</td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="w-100 row mt-5">
                <div class="col-6 pe-5">
                    <div class="d-flex flex-column justify-content-end align-items-end">
                        <div class="d-flex align-items-center">
                            <h3 class="text-warning me-2">9.8</h3>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                        <small>99.874 Vote</small>
                    </div>
                </div>
                <div class="col-6 ps-5" style="border-left: 2px solid #c7c7c7">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-heart text-danger me-2"></i>
                        <span>Masukan Wishlist</span>
                    </div>
                    <small>7.000.000 Orang</small>
                </div>
            </div>
            <div class="d-flex w-100 mt-3 gap-3">
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        Bioskop
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#">Bogor</a></li>
                        <li><a class="dropdown-item" href="#">Jakarta Timur</a></li>
                        <li><a class="dropdown-item" href="#">Jakarta Barat</a></li>
                    </ul>
                </div>

                @php
                    // ambil query params : request() -> get ('namaquery')
                    // kalau ada di url ada ?sortirHarga dan nilainya ASC ganti jadi DESC
                    if (request()->get('sortirHarga') == 'ASC') {
                        $sortirHarga = 'DESC';
                    } elseif (request()->get('sortirHarga') == 'DESC') {
                        // kalau ada di url ada ?sortirHarga dan nilainya DESC ganti jadi ASC
                        $sortirHarga = 'ASC';
                    } else {
                        // kalau baru pertama kali sort pake ASC
                        $sortirHarga = 'ASC';
                    }

                    if (request()->get('sortirAlfabet') == 'ASC') {
                        $sortirAlfabet = 'DESC';
                    } elseif (request()->get('sortirAlfabet') == 'DESC') {
                        $sortirAlfabet = 'ASC';
                    } else {
                        $sortirAlfabet = 'ASC';
                    }
                @endphp
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        Sortir
                    </button>
                    <ul class="dropdown-menu">
                        {{-- querry params (?) di url : search, soft, limit form method="get" atau href="?" --}}
                        <li><a class="dropdown-item" href="?sortirHarga={{ $sortirHarga }}">Harga</a></li>
                        <li><a class="dropdown-item" href="?sortirAlfabet={{ $sortirAlfabet }}">Alphabet</a></li>
                    </ul>
                </div>
            </div>
            <div class="mb-5">
                @foreach ($movie['schedules'] as $schedule)
                    <div class="w-100 my-3">
                        <div class="d-flex justify-content-between">
                            {{-- Kiri --}}
                            <div>
                                <i class="fas solid fa-building"></i><b
                                    class="ms-2"></b>{{ $schedule['cinema']['name'] }}</b>
                                <br>
                                <small class="ms-3">{{ $schedule['cinema']['location'] }}</small>
                            </div>
                            {{-- Kanan --}}
                            <div>
                                <b>Rp. {{ number_format($schedule['price'], 0, ',', '.') }}</b>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-3 my-3">
                            @foreach ($schedule['hours'] as $index => $hours)
                                {{-- this : mengirim element html yang di klik ke js --}}
                                <div class="btn btn-outline-secondary"
                                    onclick="selectedHour('{{ $schedule->id }}', '{{ $index }}', this)">
                                    {{ $hours }}</div>
                            @endforeach
                        </div>
                        <hr>
                    </div>
                @endforeach
                <div class="w-100 p-2 text-center fixed-bottom" id="wrapper-btn">
                    <a href="" id="btn-ticket"><i class="fa-solid fa-ticket"></i> Beli Tiket</a>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        let selectedHours = null;
        let selectedSchedule = null;
        let lastClickedElement = null;

        function selectedHour(scheduleId, hourId, el) {
            // memindahkan data dari parameter ke variable luar
            selectedHours = hourId;
            selectedSchedule = scheduleId;

            // memberikan styling warna ke kotak jam (element yang di klik)
            if (lastClickedElement) {
                // kalau ada jam sebelumnya yang dipilih, jam sebelumnya dikembalikan ke tanpa warna
                lastClickedElement.style.background = "";
                lastClickedElement.style.color = "";
                lastClickedElement.style.borderColor = "";
            }
            // beri warna ke element baru yang di klik
            el.style.background = "#112646"; // warna biru
            el.style.color = "white";
            el.style.borderColor = "#112646";
            // update lastClickedElement ke el baru
            lastClickedElement = el;

            let btnWrapper = document.querySelector("#wrapper-btn");
            let btnTicket = document.querySelector("#btn-ticket");
            btnWrapper.style.background = "#112646";
            btnTicket.style.color = "white";
            btnWrapper.style.borderColor = "#112646";

            // set route
            let url = "{{ route('schedules.show_seats', ['scheduleId' => ':schedule', 'hourId' => ':hour']) }}".replace(':schedule', scheduleId).replace(':hour', hourId);
            // replace untuk mengganti :schedule dan :hour menjadi data yang sebenarnya
            // isi href pada a beli tiket
            btnTicket.href = url;
        }
    </script>
@endpush
