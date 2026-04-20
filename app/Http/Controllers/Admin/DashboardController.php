<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PresentationSetup;
use App\Models\ResearchGroup;
use App\Models\Room;

class DashboardController extends Controller
{
    public function index()
    {
        $totalCategories = Category::count();
        $totalSetups = PresentationSetup::count();
        $openRegistrations = PresentationSetup::where('registration_status', 'open')->count();
        $totalRooms = Room::count();
        $totalGroups = ResearchGroup::count();
        $ongoingPresentations = ResearchGroup::where('presentation_status', 'ongoing')->count();
        $completedPresentations = ResearchGroup::where('presentation_status', 'completed')->count();

        $stats = [
            'total_categories' => $totalCategories,
            'total_setups' => $totalSetups,
            'open_registrations' => $openRegistrations,
            'total_rooms' => $totalRooms,
            'total_groups' => $totalGroups,
            'ongoing_presentations' => $ongoingPresentations,
            'completed_presentations' => $completedPresentations,
        ];

        $activeSetup = PresentationSetup::with(['category', 'rooms', 'researchGroups'])
            ->where('registration_status', 'open')
            ->latest()
            ->first();

        if (!$activeSetup) {
            $activeSetup = PresentationSetup::with(['category', 'rooms', 'researchGroups'])
                ->latest()
                ->first();
        }

        $currentActivity = [
            'category_name' => $activeSetup?->category?->name ?? 'No active setup',
            'registration_status' => $activeSetup ? ucfirst($activeSetup->registration_status) : 'Closed',
            'rooms_in_use' => $activeSetup?->rooms?->count() ?? 0,
            'queued_groups' => $activeSetup
                ? $activeSetup->researchGroups->where('presentation_status', 'queued')->count()
                : 0,
            'completed_groups' => $activeSetup
                ? $activeSetup->researchGroups->where('presentation_status', 'completed')->count()
                : 0,
            'delayed_groups' => $activeSetup
                ? $activeSetup->researchGroups->where('presentation_status', 'delayed')->count()
                : 0,
            'no_show_groups' => $activeSetup
                ? $activeSetup->researchGroups->where('presentation_status', 'no_show')->count()
                : 0,
        ];

        $roomSnapshots = [];

        if ($activeSetup) {
            $rooms = Room::where('presentation_setup_id', $activeSetup->id)
                ->orderBy('display_order')
                ->get();

            foreach ($rooms as $room) {
                $currentPresenter = ResearchGroup::where('presentation_setup_id', $activeSetup->id)
                    ->where('assigned_room_id', $room->id)
                    ->where('presentation_status', 'ongoing')
                    ->orderBy('queue_number')
                    ->first();

                $nextPresenter = ResearchGroup::where('presentation_setup_id', $activeSetup->id)
                    ->where('assigned_room_id', $room->id)
                    ->where('presentation_status', 'queued')
                    ->orderBy('queue_number')
                    ->first();

                $remainingGroups = ResearchGroup::where('presentation_setup_id', $activeSetup->id)
                    ->where('assigned_room_id', $room->id)
                    ->whereIn('presentation_status', ['queued', 'delayed', 'ongoing'])
                    ->count();

                $roomSnapshots[] = [
                    'room_name' => $room->room_name,
                    'room_status' => $room->room_status,
                    'current_presenter' => $currentPresenter?->project_title ?? 'No active presenter',
                    'next_presenter' => $nextPresenter?->project_title ?? 'No next presenter',
                    'remaining_groups' => $remainingGroups,
                ];
            }
        }

        $recentGroups = ResearchGroup::with(['presentationSetup.category', 'room'])
            ->latest()
            ->take(8)
            ->get();

        $recentActivities = $recentGroups->map(function ($group) {
            $statusLabel = match ($group->presentation_status) {
                'completed' => 'Presentation completed',
                'ongoing' => 'Presentation started',
                'delayed' => 'Presentation delayed',
                'no_show' => 'Marked as no-show',
                'queued' => 'Newly queued',
                default => 'Recently updated',
            };

            return [
                'title' => $group->project_title ?: 'Untitled Project',
                'message' => $statusLabel . ' • ' . ($group->presentationSetup?->category?->name ?? 'No Category'),
                'room' => $group->room?->room_name ?? 'No Room',
                'time' => optional($group->updated_at ?? $group->created_at)?->diffForHumans(),
            ];
        })->values()->all();

        $groupsPerCategory = PresentationSetup::with('category')
            ->withCount('researchGroups')
            ->get()
            ->map(function ($setup) {
                return [
                    'label' => $setup->category?->name ?? 'No Category',
                    'value' => $setup->research_groups_count,
                ];
            })
            ->filter(fn ($item) => $item['label'] !== null)
            ->values();

        $statusBreakdown = collect([
            ['label' => 'Queued', 'value' => ResearchGroup::where('presentation_status', 'queued')->count()],
            ['label' => 'Ongoing', 'value' => ResearchGroup::where('presentation_status', 'ongoing')->count()],
            ['label' => 'Completed', 'value' => ResearchGroup::where('presentation_status', 'completed')->count()],
            ['label' => 'Delayed', 'value' => ResearchGroup::where('presentation_status', 'delayed')->count()],
            ['label' => 'No Show', 'value' => ResearchGroup::where('presentation_status', 'no_show')->count()],
        ]);

        $roomUtilization = Room::orderBy('display_order')
            ->get()
            ->map(function ($room) {
                $assignedCount = ResearchGroup::where('assigned_room_id', $room->id)->count();

                return [
                    'label' => $room->room_name,
                    'value' => $assignedCount,
                ];
            });

        $queueProgress = collect([
            ['label' => 'Queued', 'value' => ResearchGroup::where('presentation_status', 'queued')->count()],
            ['label' => 'Completed', 'value' => ResearchGroup::where('presentation_status', 'completed')->count()],
            ['label' => 'Delayed', 'value' => ResearchGroup::where('presentation_status', 'delayed')->count()],
            ['label' => 'No Show', 'value' => ResearchGroup::where('presentation_status', 'no_show')->count()],
        ]);

        $chartData = [
            'groups_per_category' => $groupsPerCategory->all(),
            'status_breakdown' => $statusBreakdown->all(),
            'room_utilization' => $roomUtilization->all(),
            'queue_progress' => $queueProgress->all(),
        ];

        return view('admin.dashboard', compact(
            'stats',
            'currentActivity',
            'roomSnapshots',
            'recentActivities',
            'chartData'
        ));
    }
}