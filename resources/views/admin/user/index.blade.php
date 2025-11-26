@extends('templates.app')

@section('content')
    <div class="container mt-3">
        @if (Session::get('success'))
            <div class="alert alert-success"> {{ Session::get('success') }}</div>
        @endif
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.users.trash') }}" class="btn btn-secondary"> Data Sampah</a>
            <a href="{{ route('admin.users.export') }}" class="btn btn-primary">Export (.xlsx)</a>
            <a href="{{ route('admin.users.create') }}" class="btn btn-success">Tambah Data</a>
        </div>
        <h5 class="mt-3">Data Petugas & Staff</h5>
        <table class="table table-bordered" id="tableUser">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama petugas</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
@endsection

@push('script')
    {{-- konten dinamis js --}}
    <script>
        $(function() {
            $("#tableUser").DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admin.users.datatables') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'name',
                        name: 'name',
                        ordedrable: true,
                        searchable: true
                    },
                    {
                        data: 'email',
                        name: 'email',
                        ordedrable: true,
                        searchable: true
                    },
                    {
                        data: 'role',
                        name: 'role',
                        ordedrable: true,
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
    </script>
@endpush
