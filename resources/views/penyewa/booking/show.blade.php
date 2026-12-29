<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Booking</title>
    @vite('resources/sass/app.scss')
</head>
<body>
    <div class="container" style="max-width: 600px; margin: auto; padding-top: 2rem;">
        <a href="{{ route('booking.index') }}" class="btn btn-primary">Kembali</a>
        <h1 class="text-center">Detail Booking</h1>

        <table class="table table-bordered bg-white mt-3">
            <tr><th>Kost</th><td>{{ $booking->room->kost->name ?? '-' }}</td></tr>
            <tr><th>Kamar</th><td>{{ $booking->room->room_name ?? '-' }}</td></tr>
            <tr><th>Harga</th><td>Rp{{ number_format($booking->room->price ?? 0, 0, ',', '.') }}/bulan</td></tr>
            <tr><th>Tanggal Booking</th><td>{{ $booking->booking_date }}</td></tr>
            <tr><th>Tanggal Mulai</th><td>{{ $booking->start_date }}</td></tr>
            <tr><th>Tanggal Selesai</th><td>{{ $booking->end_date }}</td></tr>
            <tr><th>Status</th><td>{{ $booking->status }}</td></tr>
        </table>
    </div>
    @vite('resources/js/app.js')
    @include('sweetalert::alert')
</body>
</html>
