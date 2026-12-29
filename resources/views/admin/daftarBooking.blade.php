<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    @vite('resources/sass/app.scss')
</head>
<body>
    <div class="container" style="padding-top: 2rem;">
        <h1><b>Daftar Booking</b></h1>
        <a href="{{ route('dashboard-admin.index') }}" class="btn btn-primary">Kembali</a>

        <table class="table table-bordered table-hover table-striped bg-white mt-3">
            <thead>
                <tr>
                    <th>Penyewa</th>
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
                        <td>{{ $booking->user->username ?? '-' }}</td>
                        <td>{{ $booking->room->kost->name ?? '-' }}</td>
                        <td>{{ $booking->room->room_name ?? '-' }}</td>
                        <td>{{ $booking->start_date }}</td>
                        <td>{{ $booking->end_date }}</td>
                        <td>{{ $booking->status }}</td>
                        <td>
                            @if ($booking->status === 'pending')
                                <form action="{{ route('dashboard-admin.bookingConfirm', $booking->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">Konfirmasi</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">Belum ada booking.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @vite('resources/js/app.js')
    @include('sweetalert::alert')
</body>
</html>
