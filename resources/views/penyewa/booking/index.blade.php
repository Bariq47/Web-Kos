<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Saya</title>
    @vite('resources/sass/app.scss')
</head>
<body>
    <div class="container" style="padding-top: 2rem;">
        <h1><b>Booking Saya</b></h1>
        <a href="{{ route('dashboard-penyewa.index') }}" class="btn btn-primary">Kembali</a>
        <a href="{{ route('booking.create') }}" class="btn btn-success">Buat Booking</a>

        @if ($errors->any())
            <div class="alert alert-danger mt-3">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <table class="table table-bordered table-hover table-striped bg-white mt-3">
            <thead>
                <tr>
                    <th>Kost</th>
                    <th>Kamar</th>
                    <th>Tanggal Mulai</th>
                    <th>Tanggal Selesai</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr>
                        <td>{{ $booking->room->kost->name ?? '-' }}</td>
                        <td>{{ $booking->room->room_name ?? '-' }}</td>
                        <td>{{ $booking->start_date }}</td>
                        <td>{{ $booking->end_date }}</td>
                        <td>{{ $booking->status }}</td>
                        <td>
                            <a href="{{ route('booking.show', $booking->id) }}" class="btn btn-primary btn-sm">Detail</a>
                            @if ($booking->status === 'pending')
                                <a href="{{ route('booking.edit', $booking->id) }}" class="btn btn-warning btn-sm">Edit</a>
                                <form action="{{ route('booking.destroy', $booking->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Batalkan booking ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Batalkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center">Belum ada booking.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @vite('resources/js/app.js')
    @include('sweetalert::alert')
</body>
</html>
