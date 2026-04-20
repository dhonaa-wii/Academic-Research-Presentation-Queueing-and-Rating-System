<?php

namespace App\Http\Controllers\Panelist;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Panelist;
use App\Models\ResearchGroup;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $panelist = Panelist::with('rooms')->find(session('panelist_id'));

        if (!$panelist) {
            $request->session()->forget(['panelist_id', 'panelist_name']);

            return redirect()
                ->route('panelist.login')
                ->with('error', 'Your session is invalid. Please log in again.');
        }

        $room = $panelist->rooms()->first();

        if (!$room) {
            return view('panelist.dashboard', [
                'panelist' => $panelist,
                'room' => null,
                'roomStatus' => 'not_assigned',
                'queuedCount' => 0,
                'remainingCount' => 0,
                'completedCount' => 0,
                'currentGroup' => null,
                'recommendedGroup' => null,
                'continueGroup' => null,
                'nextGroup' => null,
                'activeEvaluation' => null,
            ]);
        }

        $groupsBaseQuery = ResearchGroup::query()
            ->with(['groupMembers'])
            ->where('assigned_room_id', $room->id)
            ->orderByRaw('CASE WHEN scheduled_datetime IS NULL THEN 1 ELSE 0 END')
            ->orderBy('scheduled_datetime')
            ->orderBy('queue_number');

        $queuedCount = (clone $groupsBaseQuery)
            ->where('presentation_status', 'queued')
            ->count();

        $remainingCount = (clone $groupsBaseQuery)
            ->whereIn('presentation_status', ['queued', 'ongoing', 'delayed'])
            ->count();

        $completedCount = (clone $groupsBaseQuery)
            ->where('presentation_status', 'completed')
            ->count();

        $currentGroup = (clone $groupsBaseQuery)
            ->whereIn('presentation_status', ['ongoing', 'delayed'])
            ->orderByRaw("CASE WHEN presentation_status = 'ongoing' THEN 0 ELSE 1 END")
            ->first();

        $today = now()->toDateString();

        $recommendedGroup = null;
        $continueGroup = null;
        $nextGroup = null;

        if ($currentGroup) {
            $nextGroup = (clone $groupsBaseQuery)
                ->where('presentation_status', 'queued')
                ->where(function ($query) use ($currentGroup) {
                    $query->where('scheduled_datetime', '>', $currentGroup->scheduled_datetime)
                          ->orWhere(function ($subQuery) use ($currentGroup) {
                              $subQuery->whereNull('scheduled_datetime')
                                  ->where('queue_number', '>', $currentGroup->queue_number ?? 0);
                          });
                })
                ->first();
        } else {
            $recommendedGroup = (clone $groupsBaseQuery)
                ->where('presentation_status', 'queued')
                ->whereDate('scheduled_datetime', $today)
                ->first();

            $continueGroup = (clone $groupsBaseQuery)
                ->whereIn('presentation_status', ['queued', 'no_show'])
                ->first();

            $nextGroup = $recommendedGroup ?: $continueGroup;
        }

        $activeTargetGroup = $currentGroup;

        $activeEvaluation = null;

        if ($activeTargetGroup) {
            $activeEvaluation = Evaluation::query()
                ->where('research_group_id', $activeTargetGroup->id)
                ->where('panelist_id', $panelist->id)
                ->with('scores')
                ->first();
        }

        return view('panelist.dashboard', [
            'panelist' => $panelist,
            'room' => $room,
            'roomStatus' => $room->room_status ?? 'not_started',
            'queuedCount' => $queuedCount,
            'remainingCount' => $remainingCount,
            'completedCount' => $completedCount,
            'currentGroup' => $currentGroup,
            'recommendedGroup' => $recommendedGroup,
            'continueGroup' => $continueGroup,
            'nextGroup' => $nextGroup,
            'activeEvaluation' => $activeEvaluation,
        ]);
    }
}