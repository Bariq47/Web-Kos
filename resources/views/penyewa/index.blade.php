<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> </title>
    @vite('resources/sass/app.scss')
</head>
<body>

    <nav class="navbar navbar-expand-md navbar-dark bg-primary">
        <div class="container">
            <a href="{{ url('/homee') }}" class="navbar-brand mb-0 h1"><i class="bi-hexagon-fill me-2"></i> Penyewa Dashboard</a>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                @csrf
            </form>
            <a href="{{ route('logout') }}" class="btn btn-outline-light my-2 ms-md-2"
                onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Logout
            </a>
    </nav>
    <div class="container mt-4">
        <h4>Penyewa Dashboard</h4>
        <a href="{{ route('booking.index') }}" class="btn btn-primary mb-3">Booking Saya</a>
        <table class="table table-bordered table-hover table-striped mb-0 bg-white" id="tableKos">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Alamat</th>
                    <th>Deskripsi</th>
                    <th>Harga</th>
                    <th>Ketersediaan</th>
                    <th>Nama Pemilik</th>
                    <th>Gambar</th>
                    <th>Aksi</th>

                </tr>
            </thead>
            <tbody>
                @foreach ($kosts as $kost)
                    @foreach ($kost->rooms as $room)
                        <tr>
                            <td>{{ $kost->name }}</td>
                            <td>{{ $kost->address }}</td>
                            <td>{{ $kost->description }}</td>
                            <td>{{ $room->price }}</td>
                            <td>{{ $room->availability ? 'Tersedia' : 'Tidak Tersedia' }}</td>
                            <td>{{ $room->description }}</td>
                            <td>
                                @if ($kost->encrypted_photoname)
                                    <img src="{{ asset('storage/files/DocumentPhotoKost/' . $kost->encrypted_photoname) }}"
                                        alt="{{ $kost->name }}" style="width: 100px; height: auto;">
                                @endif
                            </td>
                            <td>
                                @if ($room->availability)
                                    <a href="{{ route('booking.create', ['room_id' => $room->id]) }}" class="btn btn-success btn-sm">Booking</a>
                                @endif
                                <form action="{{ route('wishlist.toggle', $room->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary btn-sm">Wishlist</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>






    </div>
    @vite('resources/js/app.js')
</body>
</html>
