@extends('templates.app')

@section('content')
    <div class="w-75 d-block mx-auto my-5 p-4">
        <h5 class="text-center my-3">Edit data Petugas</h5>
        <form method="POST" action="{{ route('admin.users.update', $user['id']) }}">
            @csrf
            {{-- mengubah method post menjadi put seperti route nya --}}
            @method('PUT')
            <div class="mb-3">
                <label for="name" class="form-table">Nama Petugas :</label>
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ $user['name'] }}">
                @error('name')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>
            <div class="mb-3">
                <label for="email" class="form-table">Email :</label>
                <input id="email" cols="30" rows="3" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ $user['email'] }}"></input>
                @error('email')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-table">Password :</label>
                <input id="password" type="password" cols="30" rows="3" class="form-control @error('password') is-invalid @enderror" name="password"></input>
                @error('password')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>
            <button class="btn btn-primary" type="submit">Edit data</button>
        </form>
    </div>
@endsection
