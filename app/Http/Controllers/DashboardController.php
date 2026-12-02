<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $summary = null;

        if ($user->role === UserRole::Owner) {
            $propertyIds = $user->properties()->select('id');

            $summary = [
                'properties' => $user->properties()->count(),
                'rooms' => Room::whereIn('property_id', $propertyIds)->count(),
                'available' => Room::whereIn('property_id', $propertyIds)->where('status', 'available')->count(),
            ];
        }

        return view('dashboard', compact('user', 'summary'));
    }
}
