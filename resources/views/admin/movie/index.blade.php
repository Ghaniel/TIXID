@extends('templates.app')
@section('content')
    <div class="container my-5">
        @if (Session::get('success'))
            <div class="alert alert-success">{{ Session::get('success') }}</div>
        @endif
        @if (Session::get('error'))
            <div class="alert alert-danger">{{ Session::get('error') }}</div>
        @endif
        <div class="d-flex justify-content-end">
            <a href="{{ route('admin.movies.trash') }}" class="btn btn-secondary">Data Sampah</a>
            <a href="{{ route('admin.movies.export') }}" class="btn btn-primary me-2">Export (.xlsx)</a>
            <a href="{{ route('admin.movies.create') }}" class="btn btn-success">Tambah Data</a>
        </div>
        <h5 class="mb-5">Data Film</h5>
        <table class="table table-bordered" id="tableMovie">
            <thead>
                <tr class="text-center">
                    <th>#</th>
                    <th>Poster</th>
                    <th>Judul Film</th>
                    <th>Status Aktif</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </table>
        <!-- Modal -->
        <div class="modal fade" id="modalDetail" tabindex="-1" aria-labelledby="modalDetailLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="modalDetailLabel">Detail Film</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="modalDetailBody">
                        ...
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary">Save changes</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    {{-- konten dinamis js --}}
    <script>
        $(function() {
            $("#tableMovie").DataTable({
                processing: true, // tanda load pas lagi ada proses data
                serverSide: true, // data di proses di belakang (controller)
                ajax: "{{ route('admin.movies.datatables') }}", // memanggil route
                columns: [ // urutan td
                    {
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'imgPoster',
                        name: 'imgPoster',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'title',
                        name: 'title',
                        ordedrable: true,
                        searchable: true
                    },
                    {
                        data: 'activeBadge',
                        name: 'activeBadge',
                        orderable: true,
                        searchable: true
                    },
                    {
                        data: 'btnActions',
                        name: 'btnActions',
                        orderable: false,
                        searchable: false
                    },
                ]
            })
        })

        function showModal(item) {
            let image = "{{ asset('storage/') }}" + "/" + item.poster;
            // buat object data untuk menampung data film yang di klik
            // backtip (diatas tab) : menulis string lebih dari 1 baris
            let content = `
            <img src="${image}" width="120" class="d-block mx-auto my-3">
            <ul>
                <li>Judul Film : ${item.title} </li>
                <li>Durasi : ${item.duration} </li>
                <li>Genre : ${item.genre} </li>
                <li>Sutradara : ${item.director} </li>
                <li>Usia Minimal : <span class="badge badge-danger"> ${item.age_rating} </span></li>
                <li>Deskripsi : ${item.description} </li>
            </ul>
            `;
            // document.querySelector : mengambil element dari html, # berdasarkan id
            let modalBody = document.querySelector('#modalDetailBody');
            // innerHTML : simpan konten html
            modalBody.innerHTML = content;
            let modalDetail = document.querySelector('#modalDetail');
            // memunculkan modal bootstrap
            new bootstrap.Modal(modalDetail).show();
        }
    </script>
@endpush
