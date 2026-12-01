@extends('layouts.admin')

@section('title', 'Akun Monitoring Website Kota Metro')

@section('content')

<section id="tampil-akun">
    <table border="1" >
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
                <button>Edit</button>
                <button>Hapus</button>
            </td>
        </tr>
    </table>
</section>

<section id="buat-akun">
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