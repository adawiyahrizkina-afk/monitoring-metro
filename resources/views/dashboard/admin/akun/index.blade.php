@extends('layouts.admin')

@section('title', 'Akun Monitoring Website Kota Metro')

@section('content')

<section id="tampil-akun" class="account-page">
    <div class="card">
        <div class="account-page-header">
            <h1>akun</h1>
            <p>
                Halaman ini menampilkan daftar akun monitoring website Kota Metro.
            </p>
            <button id="buat-akun-btn" class="btn btn-check-all">Buat Akun</button>
        </div>
        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif
        <table border="1">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($users as $user)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->role }}</td>
                    <td>
                        <button
                            type="button"
                            class="edit"
                            data-edit-account
                            data-id="{{ $user->id }}"
                            data-name="{{ $user->name }}"
                            data-email="{{ $user->email }}"
                            data-role="{{ $user->role }}">Edit</button>
                        <form
                            action="{{ route('akun.destroy', $user) }}"
                            method="POST"
                            class="inline-form"
                            data-confirm-account-delete>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="delete" @disabled($user->is(auth()->user()))>
                                {{ $user->is(auth()->user()) ? 'Akun aktif' : 'Hapus' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Belum ada akun.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div
        class="pop-up {{ $errors->any() && !old('user_id') ? 'is-open' : '' }}"
        id="buat-akun"
        aria-hidden="{{ $errors->any() && !old('user_id') ? 'false' : 'true' }}">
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
                <button type="button" class="delete full-width-action" data-close-create-account>Batal</button>
                <button type="submit" class="btn btn-check-all full-width-action">Buat Akun</button>
            </div>
        </form>
    </div>

    <div
        class="pop-up {{ $errors->any() && old('user_id') ? 'is-open' : '' }}"
        id="edit-akun"
        aria-hidden="{{ $errors->any() && old('user_id') ? 'false' : 'true' }}">
        <h2>Edit Akun</h2>
        <form
            action="{{ route('akun.update', ['user' => old('user_id', '__USER_ID__')]) }}"
            data-update-url-template="{{ route('akun.update', ['user' => '__USER_ID__']) }}"
            method="POST">
            @csrf
            @method('PUT')
            <input type="hidden" name="user_id" value="{{ old('user_id') }}">

            <label for="edit-nama">Nama Lengkap</label>
            <input type="text" name="nama" id="edit-nama" value="{{ old('nama') }}" required>
            @error('nama') <p role="alert">{{ $message }}</p> @enderror

            <label for="edit-email">Email</label>
            <input type="email" name="email" id="edit-email" value="{{ old('email') }}" required>
            @error('email') <p role="alert">{{ $message }}</p> @enderror

            <label for="edit-password">Password baru (opsional)</label>
            <input type="password" name="password" id="edit-password" placeholder="Kosongkan jika tidak ingin mengganti">
            @error('password') <p role="alert">{{ $message }}</p> @enderror

            <label for="edit-role">Role</label>
            <select name="role" id="edit-role" required>
                <option value="admin" @selected(old('role') === 'admin')>admin</option>
                <option value="kabid" @selected(old('role') === 'kabid')>kabid</option>
                <option value="user" @selected(old('role') === 'user')>user</option>
            </select>
            @error('role') <p role="alert">{{ $message }}</p> @enderror

            <div class="buttons">
                <button type="button" class="delete full-width-action" data-close-edit-account>Batal</button>
                <button type="submit" class="btn btn-check-all full-width-action">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</section>

@endsection