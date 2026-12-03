<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $summary = null;
        $activeBookings = collect();

        if ($user->role === UserRole::Owner) {
            $propertyIds = $user->properties()->select('id');

            $summary = [
                'properties' => $user->properties()->count(),
                'rooms' => Room::whereIn('property_id', $propertyIds)->count(),
                'available' => Room::whereIn('property_id', $propertyIds)->where('status', 'available')->count(),
                'occupied' => Room::whereIn('property_id', $propertyIds)->where('status', 'occupied')->count(),
            ];

            $activeBookings = Booking::query()
                ->with(['tenant', 'room.property', 'invoices' => function ($query): void {
                    $query->where('status', InvoiceStatus::Unpaid->value)
                        ->orderBy('due_date');
                }])
                ->where('status', BookingStatus::Active->value)
                ->whereHas('room', fn ($query) => $query->whereIn('property_id', $propertyIds))
                ->latest('id')
                ->get();
        }

        return view('dashboard', compact('user', 'summary', 'activeBookings'));
    }
}
