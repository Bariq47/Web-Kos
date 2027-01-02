<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add daily pricing to rooms and the chosen rental type + price snapshot
     * to bookings. The existing rooms.price column stays as the monthly
     * price, so the current API contract (`price` = per month) keeps working.
     */
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->decimal('price_per_day', 10, 2)
                ->nullable()
                ->after('price');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('rental_type', ['daily', 'monthly'])
                ->default('monthly')
                ->after('end_date');
            $table->decimal('total_price', 10, 2)
                ->nullable()
                ->after('rental_type');
        });

        $this->backfillExistingBookings();
    }

    /**
     * Existing bookings predate daily pricing, so they are treated as
     * monthly rentals at the room's current monthly price.
     */
    private function backfillExistingBookings(): void
    {
        DB::table('bookings')
            ->orderBy('id')
            ->chunkById(100, function ($bookings) {
                foreach ($bookings as $booking) {
                    $roomPrice = DB::table('rooms')
                        ->where('id', $booking->room_id)
                        ->value('price');

                    if ($roomPrice === null) {
                        continue;
                    }

                    $months = $this->billableMonths(
                        Carbon::parse($booking->start_date),
                        Carbon::parse($booking->end_date)
                    );

                    DB::table('bookings')
                        ->where('id', $booking->id)
                        ->update([
                            'rental_type' => 'monthly',
                            'total_price' => round($months * (float) $roomPrice, 2),
                        ]);
                }
            });
    }

    /**
     * Whole calendar months between the dates, plus one extra month when
     * any remainder days remain; always at least one month.
     */
    private function billableMonths(Carbon $start, Carbon $end): int
    {
        if ($end->lte($start)) {
            return 1;
        }

        $fullMonths = (int) $start->diffInMonths($end);
        $anchor = $start->copy()->addMonthsNoOverflow($fullMonths);

        return max(1, $fullMonths + ($anchor->diffInDays($end) > 0 ? 1 : 0));
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['rental_type', 'total_price']);
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn('price_per_day');
        });
    }
};
