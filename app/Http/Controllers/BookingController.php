<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Room;
use App\Notifications\BookingConfirmed;
use App\Services\BillingService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class BookingController extends Controller
{
    public function __construct(private readonly BillingService $billing) {}

    public function create(Room $room): View
    {
        $this->ensureBookable($room);

        $room->load(['property', 'facilities']);

        return view('bookings.create', compact('room'));
    }

    public function store(StoreBookingRequest $request, Room $room): RedirectResponse
    {
        $this->ensureBookable($room);

        try {
            $booking = DB::transaction(function () use ($request, $room): Booking {
                $lockedRoom = Room::query()
                    ->whereKey($room->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $hasLiveBooking = $lockedRoom->bookings()
                    ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Active->value])
                    ->exists();

                if ($lockedRoom->status !== RoomStatus::Available || $hasLiveBooking) {
                    throw ValidationException::withMessages([
                        'room' => 'Kamar ini sudah tidak tersedia. Silakan pilih kamar lain.',
                    ]);
                }

                $booking = Booking::create([
                    'room_id' => $lockedRoom->id,
                    'tenant_id' => $request->user()->id,
                    'status' => BookingStatus::Pending,
                    'price_monthly' => $lockedRoom->price_monthly,
                    'start_date' => $request->validated('start_date'),
                ]);

                $this->billing->createFirstInvoice($booking);

                return $booking;
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw ValidationException::withMessages([
                    'room' => 'Kamar ini baru saja dibooking orang lain. Silakan pilih kamar lain.',
                ]);
            }

            throw $exception;
        } catch (RuntimeException $exception) {
            Log::error('booking.payment_setup_failed', [
                'room_id' => $room->id,
                'message' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'payment' => 'Pembayaran belum bisa disiapkan. Silakan coba lagi.',
            ]);
        }

        $booking->load('room');
        $booking->tenant->notify(new BookingConfirmed($booking));

        return redirect()
            ->route('bookings.show', $booking)
            ->with('status', 'Booking dibuat. Selesaikan pembayaran untuk mengaktifkan sewa.');
    }

    public function stop(Booking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        $this->billing->requestCancellation($booking);

        return redirect()
            ->route('bookings.show', $booking)
            ->with('status', 'Permintaan berhenti sewa diterima. Sewa tetap aktif sampai tanggal tagihan berikutnya.');
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->load(['room.property']);

        $invoice = $booking->invoices()
            ->where('status', InvoiceStatus::Unpaid->value)
            ->latest('id')
            ->first()
            ?? $booking->invoices()->latest('id')->first();

        return view('bookings.show', compact('booking', 'invoice'));
    }

    private function ensureBookable(Room $room): void
    {
        $room->loadMissing('property');

        abort_unless($room->property?->is_published, 404);

        if ($room->status !== RoomStatus::Available) {
            abort(404, 'Kamar tidak tersedia.');
        }
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'bookings_one_live_per_room')
            || str_contains($message, 'UNIQUE constraint failed: bookings.room_id');
    }
}
