@extends('layouts.admin')

@section('title', 'Akun Monitoring Website Kota Metro')

@section('content')

<section id="tampil-akun">
    <div class="card">
        <div class="page-header">
            <h1>akun</h1>
            <p>
                Halaman ini menampilkan daftar akun monitoring website Kota Metro.
            </p>
            <button id="buat-akun-btn" class="btn btn-check-all">Buat Akun</button>
        </div>
        <table border="1">
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Role</th>
                <th>Aksi</th>
            </tr>
            <tr>
                <td>1</td>
                <td>Admin</td>
                <td>admin@example.com</td>
                <td>admin</td>
                <td>
                    <button class="edit">Edit</button>
                    <button class="delete">Hapus</button>
                </td>
            </tr>
        </table>
    </div>
</section>

<section id="buat-akun" class="pop-up">
    <input type="text" name="" id="" placeholder="Nama Lengkap">
    <input type="email" name="" id="" placeholder="Email">
    <input type="password" name="" id="" placeholder="Password">

    <select name="" id="">
        <option value="" hidden>-- Pilih Role --</option>
        <option value="admin">admin</option>
        <option value="kabid">kabid</option>
        <option value="user">user</option>
    </select>
</section>

@endsection