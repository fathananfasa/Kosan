<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[var(--ink)] leading-tight">Status Booking</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            <div class="homey-card p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-[var(--ink)]">{{ $booking->room->property->name }}</h3>
                        <p class="text-sm text-[var(--muted)]">Kamar {{ $booking->room->name }}</p>
                        <p class="mt-1 text-sm text-[var(--muted)]">
                            Mulai {{ $booking->start_date->format('d M Y') }}
                        </p>
                    </div>
                    <span @class([
                        'rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-amber-100 text-amber-700' => $booking->status === \App\Enums\BookingStatus::Pending,
                        'bg-[var(--soft-green)] text-[var(--primary)]' => $booking->status === \App\Enums\BookingStatus::Active,
                        'bg-gray-100 text-[var(--muted)]' => $booking->status === \App\Enums\BookingStatus::Ended,
                        'bg-red-100 text-red-700' => $booking->status === \App\Enums\BookingStatus::Cancelled,
                    ])>
                        {{ $booking->status->label() }}
                    </span>
                </div>

                <dl class="mt-6 grid grid-cols-1 gap-4 border-t border-[var(--border)] pt-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-[var(--muted)]">Harga sewa bulanan</dt>
                        <dd class="font-medium text-[var(--ink)]">Rp {{ number_format($booking->price_monthly, 0, ',', '.') }}</dd>
                    </div>
                    @if ($booking->next_billing_date)
                        <div>
                            <dt class="text-[var(--muted)]">Tagihan berikutnya</dt>
                            <dd class="font-medium text-[var(--ink)]">{{ $booking->next_billing_date->format('d M Y') }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            @if ($invoice)
                <div class="homey-card p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-semibold text-[var(--ink)]">Tagihan pertama</h3>
                            <p class="text-sm text-[var(--muted)]">Order {{ $invoice->order_id }}</p>
                        </div>
                        <span @class([
                            'rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-amber-100 text-amber-700' => $invoice->status === \App\Enums\InvoiceStatus::Unpaid,
                            'bg-[var(--soft-green)] text-[var(--primary)]' => $invoice->status === \App\Enums\InvoiceStatus::Paid,
                            'bg-gray-100 text-[var(--muted)]' => $invoice->status === \App\Enums\InvoiceStatus::Expired,
                        ])>
                            {{ $invoice->status->label() }}
                        </span>
                    </div>

                    <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-[var(--muted)]">Periode</dt>
                            <dd class="font-medium text-[var(--ink)]">
                                {{ $invoice->period_start->format('d M Y') }} &ndash; {{ $invoice->period_end->format('d M Y') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[var(--muted)]">Jatuh tempo</dt>
                            <dd class="font-medium text-[var(--ink)]">{{ $invoice->due_date->format('d M Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-[var(--muted)]">Jumlah</dt>
                            <dd class="font-medium text-[var(--ink)]">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</dd>
                        </div>
                        @if ($invoice->paid_at)
                            <div>
                                <dt class="text-[var(--muted)]">Dibayar pada</dt>
                                <dd class="font-medium text-[var(--ink)]">{{ $invoice->paid_at->format('d M Y H:i') }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($invoice->status === \App\Enums\InvoiceStatus::Unpaid)
                        <div class="mt-6 border-t border-[var(--border)] pt-4">
                            @if (auth()->id() !== $booking->tenant_id)
                                <p class="text-sm text-[var(--muted)]">Menunggu pembayaran dari penyewa.</p>
                            @elseif ($invoice->snap_token && filled(config('services.midtrans.client_key')))
                                <button id="pay-button" type="button"
                                        class="inline-flex items-center rounded-md bg-[var(--primary)] px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-[var(--primary-dark)]">
                                    Bayar sekarang
                                </button>
                                <p id="pay-status" class="mt-2 text-sm text-[var(--muted)]">
                                    Pembayaran diproses oleh Midtrans. Status akan diperbarui setelah pembayaran diterima.
                                </p>

                                <script src="{{ config('services.midtrans.snap_url') }}"
                                        data-client-key="{{ config('services.midtrans.client_key') }}"></script>
                                <script>
                                    document.getElementById('pay-button').addEventListener('click', function () {
                                        window.snap.pay(@json($invoice->snap_token), {
                                            onSuccess: function () {
                                                document.getElementById('pay-status').textContent = 'Pembayaran berhasil. Memuat ulang status...';
                                                window.setTimeout(function () {
                                                    window.location.reload();
                                                }, 1500);
                                            },
                                            onPending: function () {
                                                document.getElementById('pay-status').textContent = 'Pembayaran menunggu penyelesaian.';
                                            },
                                            onError: function () {
                                                document.getElementById('pay-status').textContent = 'Pembayaran gagal. Silakan coba lagi.';
                                            },
                                        });
                                    });
                                </script>
                            @else
                                <p class="text-sm text-red-600">
                                    Pembayaran belum dikonfigurasi. Hubungi pemilik kos untuk menyelesaikan booking.
                                </p>
                            @endif
                        </div>
                    @elseif ($invoice->status === \App\Enums\InvoiceStatus::Paid)
                        <p class="mt-6 border-t border-[var(--border)] pt-4 text-sm text-[var(--primary)]">
                            Pembayaran diterima. Sewa kamar kamu sudah aktif.
                        </p>
                    @endif
                </div>
            @endif

            @if ($booking->status === \App\Enums\BookingStatus::Active && auth()->id() === $booking->tenant_id)
                <div class="homey-card p-6">
                    @if ($booking->cancel_requested_at)
                        <p class="text-sm text-amber-700">Permintaan berhenti sewa sudah diterima. Sewa tetap aktif sampai {{ $booking->next_billing_date?->format('d M Y') }}.</p>
                    @else
                        <p class="text-sm text-[var(--muted)]">Sewa tetap aktif sampai tanggal tagihan berikutnya setelah berhenti sewa.</p>
                        <form method="POST" action="{{ route('bookings.stop', $booking) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-red-700">Berhenti sewa</button>
                        </form>
                    @endif
                </div>
            @endif

            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('catalog.show', $booking->room->property->slug) }}"
                   class="text-sm text-[var(--muted)] hover:text-[var(--ink)]">Lihat properti</a>
                <a href="{{ route('catalog.index') }}"
                   class="text-sm text-[var(--primary)] hover:underline">Cari kos lain</a>
            </div>
        </div>
    </div>
</x-app-layout>
