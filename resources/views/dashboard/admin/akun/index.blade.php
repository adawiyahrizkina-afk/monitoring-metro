@extends('layouts.admin')

@section('title', 'Akun Monitoring Website Kota Metro')

@section('content')

<section id="tampil-akun" style="position: relative; max-width: 100%;">
    <div class="card">
        <div class="page-header">
            <h1>akun</h1>
            <p>
                Halaman ini menampilkan daftar akun monitoring website Kota Metro.
            </p>
            <button id="buat-akun-btn" class="btn btn-check-all">Buat Akun</button>
        </div>
        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
        <table border="1">
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Role</th>
            </tr>
            @forelse ($users as $user)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->role }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Belum ada akun.</td>
                </tr>
            @endforelse
        </table>
    </div>

    <div class="pop-up" id="buat-akun">
        <h2>Buat Akun</h2>

        <form action="{{ route('akun.create') }}" method="POST">
            @csrf
            <label for="nama">Nama Lengkap</label>
            <input type="text" name="nama" id="nama" value="{{ old('nama') }}" placeholder="Nama Lengkap" required>
            @error('nama') <p role="alert">{{ $message }}</p> @enderror
            <label for="email">Email</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="contoh@gmail.com" required>
            @error('email') <p role="alert">{{ $message }}</p> @enderror
            <label for="password">Password</label>
            <input type="password" name="password" id="password" placeholder="masukkan password minimal 8 karakter" required>
            @error('password') <p role="alert">{{ $message }}</p> @enderror

            <label for="role">Role</label>
            <select name="role" id="role" required>
                <option value="" hidden>-- Pilih Role --</option>
                <option value="admin" @selected(old('role') === 'admin')>admin</option>
                <option value="kabid" @selected(old('role') === 'kabid')>kabid</option>
                <option value="user" @selected(old('role') === 'user')>user</option>
            </select>
            @error('role') <p role="alert">{{ $message }}</p> @enderror

            <div class="buttons">
                <button type="button" style="width: 100%;" class="delete" id="batal-btn" onclick="document.getElementById('buat-akun').style.display='none'">Batal</button>
                <button type="submit" style="width: 100%;" class="btn btn-check-all">Buat Akun</button>
            </div>
        </form>
    </div>
</section>

<script>
    (() => {
    const buatakunbtn = document.getElementById('buat-akun-btn');
    const buatakun = document.getElementById('buat-akun');

    buatakunbtn.addEventListener('click', () => {
        buatakun.style.display = 'block';
    });

    @if ($errors->any())
        buatakun.style.display = 'block';
    @endif
    })();
</script>

@endsection