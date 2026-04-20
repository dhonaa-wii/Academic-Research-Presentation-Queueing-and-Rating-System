<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PresentationSetup;
use App\Models\ResearchGroup;
use App\Models\Room;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $setups = PresentationSetup::with('category')
            ->latest()
            ->get();

        $selectedSetup = null;
        $rooms = collect();
        $groups = collect();

        $summary = [
            'total_rooms' => 0,
            'total_groups' => 0,
            'waiting_groups' => 0,
            'ongoing_groups' => 0,
            'completed_groups' => 0,
            'absent_groups' => 0,
            'available_rooms' => 0,
            'ongoing_rooms' => 0,
            'delayed_rooms' => 0,
            'finished_rooms' => 0,
        ];

        if ($request->filled('setup_id')) {
            $selectedSetup = PresentationSetup::with(['category', 'rooms'])
                ->find($request->setup_id);

            if ($selectedSetup) {
                $rooms = Room::where('presentation_setup_id', $selectedSetup->id)
                    ->orderBy('display_order')
                    ->get();

                $groups = ResearchGroup::with(['leader', 'room'])
                    ->where('presentation_setup_id', $selectedSetup->id)
                    ->orderBy('queue_number')
                    ->get();

                $summary = [
                    'total_rooms' => $rooms->count(),
                    'total_groups' => $groups->count(),
                    'waiting_groups' => $groups->where('presentation_status', 'waiting')->count(),
                    'ongoing_groups' => $groups->where('presentation_status', 'ongoing')->count(),
                    'completed_groups' => $groups->where('presentation_status', 'completed')->count(),
                    'absent_groups' => $groups->where('presentation_status', 'absent')->count(),
                    'available_rooms' => $rooms->where('room_status', 'available')->count(),
                    'ongoing_rooms' => $rooms->where('room_status', 'ongoing')->count(),
                    'delayed_rooms' => $rooms->where('room_status', 'delayed')->count(),
                    'finished_rooms' => $rooms->where('room_status', 'finished')->count(),
                ];
            }
        }

        return view('admin.reports.index', compact(
            'setups',
            'selectedSetup',
            'rooms',
            'groups',
            'summary'
        ));
    }
}