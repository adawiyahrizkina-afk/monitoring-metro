@extends('layouts.admin')

@section('title', 'Akun Monitoring Website Kota Metro')

@section('content')

<section id="tampil-akun" style="position: relative; max-width: 100%;">
    <div class="card">
        <div style="display: flex; align-items: center; justify-content: space-between;">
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
                            style="display: inline;"
                            onsubmit="return confirm('Yakin ingin menghapus akun ini?');">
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

    <div class="pop-up" id="edit-akun">
        <h2>Edit Akun</h2>
        <form
            action="{{ route('akun.update', ['user' => '__USER_ID__']) }}"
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
                <button type="button" class="delete" style="width: 100%;" data-close-edit-account>Batal</button>
                <button type="submit" class="btn btn-check-all" style="width: 100%;">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</section>

<script>
    (() => {
        const buatakunbtn = document.getElementById('buat-akun-btn');
        const buatakun = document.getElementById('buat-akun');
        const editAkun = document.getElementById('edit-akun');
        const editForm = editAkun.querySelector('form');

        buatakunbtn.addEventListener('click', () => {
            editAkun.style.display = 'none';
            buatakun.style.display = 'block';
        });

        function openEdit(button) {
            buatakun.style.display = 'none';
            editForm.action = editForm.dataset.updateUrlTemplate.replace(
                '__USER_ID__',
                encodeURIComponent(button.dataset.id)
            );
            editForm.querySelector('[name="user_id"]').value = button.dataset.id;
            editForm.querySelector('[name="nama"]').value = button.dataset.name;
            editForm.querySelector('[name="email"]').value = button.dataset.email;
            editForm.querySelector('[name="role"]').value = button.dataset.role;
            editForm.querySelector('[name="password"]').value = '';
            editAkun.style.display = 'block';
        }

        document.querySelectorAll('[data-edit-account]').forEach((button) => {
            button.addEventListener('click', () => openEdit(button));
        });
        document.querySelector('[data-close-edit-account]').addEventListener('click', () => {
            editAkun.style.display = 'none';
        });

        @if ($errors->any())
            @if (old('user_id'))
                const editButton = Array.from(document.querySelectorAll('[data-edit-account]'))
                    .find((button) => button.dataset.id === @json((string) old('user_id')));
                if (editButton) {
                    openEdit(editButton);
                    editForm.querySelector('[name="nama"]').value = @json(old('nama'));
                    editForm.querySelector('[name="email"]').value = @json(old('email'));
                    editForm.querySelector('[name="role"]').value = @json(old('role'));
                }
            @else
                buatakun.style.display = 'block';
            @endif
        @endif
    })();
</script>

@endsection