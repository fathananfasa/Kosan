<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        return view('admin.index', [
            'properties' => Property::query()->with('owner')->latest()->get(),
            'users' => User::query()->latest()->limit(20)->get(),
            'bookings' => Booking::query()->with(['tenant', 'room.property'])->latest()->limit(20)->get(),
            'invoices' => Invoice::query()->with('booking.tenant')->latest()->limit(20)->get(),
        ]);
    }
}
