<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Booking</title>
    @vite('resources/sass/app.scss')
</head>
<body>
    <div class="container" style="max-width: 600px; margin: auto; padding-top: 2rem;">
        <a href="{{ route('booking.index') }}" class="btn btn-primary">Kembali</a>
        <h1 class="text-center">Edit Booking</h1>
        <p class="text-center">
            {{ $booking->room->kost->name ?? '-' }} — {{ $booking->room->room_name ?? '-' }}
        </p>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('booking.update', $booking->id) }}" method="POST">
            @csrf
            @method('PATCH')
            <div class="mb-3">
                <label for="start_date" class="form-label">Tanggal Mulai</label>
                <input type="date" class="form-control" id="start_date" name="start_date" value="{{ old('start_date', $booking->start_date) }}" required>
            </div>
            <div class="mb-3">
                <label for="end_date" class="form-label">Tanggal Selesai</label>
                <input type="date" class="form-control" id="end_date" name="end_date" value="{{ old('end_date', $booking->end_date) }}" required>
            </div>
            <button type="submit" class="btn btn-primary">Update Booking</button>
        </form>
    </div>
    @vite('resources/js/app.js')
    @include('sweetalert::alert')
</body>
</html>
