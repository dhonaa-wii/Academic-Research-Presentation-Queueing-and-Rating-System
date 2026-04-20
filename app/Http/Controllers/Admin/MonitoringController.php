<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PresentationSetup;
use App\Models\ResearchGroup;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MonitoringController extends Controller
{
    public function index(Request $request): View
    {
        $presentationSetups = PresentationSetup::query()
            ->with('category')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $selectedSetup = null;
        $rooms = collect();
        $selectedRoom = null;
        $queueGroups = collect();
        $currentGroup = null;
        $recommendedGroup = null;
        $continueGroup = null;
        $nextGroup = null;

        $today = now()->toDateString();

        if ($request->filled('setup_id')) {
            $selectedSetup = PresentationSetup::query()
                ->with(['category', 'rooms.panelists'])
                ->findOrFail($request->integer('setup_id'));

            $rooms = $selectedSetup->rooms
                ->sortBy('display_order')
                ->values();

            if ($rooms->isNotEmpty()) {
                $selectedRoom = $rooms->firstWhere('id', $request->integer('room_id')) ?? $rooms->first();

                $queueGroups = $this->getRoomQueue($selectedRoom);

                $currentGroup = $queueGroups->firstWhere('presentation_status', 'ongoing');

                $recommendedGroup = $queueGroups->first(function ($group) use ($today) {
                    if (!in_array($group->presentation_status, ['queued', 'no_show'], true)) {
                        return false;
                    }

                    if (!$group->scheduled_datetime) {
                        return false;
                    }

                    return Carbon::parse($group->scheduled_datetime)->toDateString() === $today;
                });

                $continueGroup = $queueGroups->first(function ($group) {
                    return in_array($group->presentation_status, ['queued', 'no_show'], true);
                });

                $nextGroup = $this->resolveNextPreviewGroup(
                    $queueGroups,
                    $currentGroup,
                    $recommendedGroup,
                    $continueGroup,
                    $today
                );
            }
        }

        return view('admin.monitoring.index', [
            'presentationSetups' => $presentationSetups,
            'selectedSetup' => $selectedSetup,
            'rooms' => $rooms,
            'selectedRoom' => $selectedRoom,
            'queueGroups' => $queueGroups,
            'currentGroup' => $currentGroup,
            'recommendedGroup' => $recommendedGroup,
            'continueGroup' => $continueGroup,
            'nextGroup' => $nextGroup,
            'today' => $today,
        ]);
    }

    public function startRoom(Request $request, Room $room): RedirectResponse
    {
        DB::transaction(function () use ($room) {
            $room->refresh();

            if ($room->room_status === 'finished') {
                return;
            }

            if (!$room->actual_start_time) {
                $room->actual_start_time = now();
            }

            $room->room_status = 'waiting';
            $room->save();

            $this->recalculateAdjustedTimes($room->fresh());
        });

        return $this->backToMonitoring($room, 'Room started successfully.');
    }

    public function finishDay(Request $request, Room $room): RedirectResponse
    {
        DB::transaction(function () use ($room) {
            $room->refresh();

            $hasOngoing = $room->researchGroups()
                ->where('presentation_status', 'ongoing')
                ->exists();

            if ($hasOngoing) {
                return;
            }

            $room->room_status = 'day_closed';
            $room->save();

            $this->recalculateAdjustedTimes($room->fresh());
        });

        return $this->backToMonitoring($room, 'Room closed for the day.');
    }

    public function finishRoom(Request $request, Room $room): RedirectResponse
    {
        DB::transaction(function () use ($room) {
            $room->refresh();

            $hasOngoing = $room->researchGroups()
                ->where('presentation_status', 'ongoing')
                ->exists();

            if ($hasOngoing) {
                return;
            }

            $hasRemaining = $room->researchGroups()
                ->whereIn('presentation_status', ['queued', 'no_show', 'delayed'])
                ->exists();

            if ($hasRemaining) {
                return;
            }

            $room->room_status = 'finished';
            $room->save();

            $this->recalculateAdjustedTimes($room->fresh());
        });

        return $this->backToMonitoring($room, 'Room marked as finished.');
    }

    public function startPresentation(Request $request, ResearchGroup $group): RedirectResponse
    {
        $room = $this->resolveRoomForGroup($group);

        DB::transaction(function () use ($group, $room) {
            $room->refresh();
            $group->refresh();

            if (in_array($room->room_status, ['not_started', 'day_closed'], true)) {
                if (!$room->actual_start_time) {
                    $room->actual_start_time = now();
                }

                $room->room_status = 'waiting';
                $room->save();
            }

            $room->room_status = 'ongoing';
            $room->save();

            if (!$group->actual_start_time) {
                $group->actual_start_time = now();
            }

            $group->presentation_status = 'ongoing';

            if (array_key_exists('is_no_show', $group->getAttributes())) {
                $group->is_no_show = false;
            }

            $group->save();

            $this->recalculateAdjustedTimes($room->fresh());
        });

        return $this->backToMonitoring($room, 'Presentation started.');
    }

    public function markNoShow(Request $request, ResearchGroup $group): RedirectResponse
    {
        $room = $this->resolveRoomForGroup($group);

        DB::transaction(function () use ($group, $room) {
            $room->refresh();
            $group->refresh();

            $maxQueue = $room->researchGroups()->max('queue_number') ?? 0;

            $group->presentation_status = 'no_show';
            $group->queue_number = $maxQueue + 1;
            $group->actual_start_time = null;
            $group->actual_end_time = null;

            if (array_key_exists('is_no_show', $group->getAttributes())) {
                $group->is_no_show = true;
            }

            $group->save();

            $room->room_status = 'waiting';
            $room->save();

            $this->normalizeQueueNumbers($room->fresh());
            $this->recalculateAdjustedTimes($room->fresh());
        });

        return $this->backToMonitoring($room, 'Group marked as no show and moved to the bottom.');
    }

    public function markDelayed(Request $request, ResearchGroup $group): RedirectResponse
    {
        $room = $this->resolveRoomForGroup($group);

        DB::transaction(function () use ($group, $room) {
            $room->refresh();
            $group->refresh();

            if (!$group->actual_start_time) {
                $group->actual_start_time = now();
            }

            $group->presentation_status = 'delayed';
            $group->save();

            $room->room_status = 'delayed';
            $room->save();

            $this->recalculateAdjustedTimes($room->fresh());
        });

        return $this->backToMonitoring($room, 'Presentation marked as delayed.');
    }

    public function completePresentation(Request $request, ResearchGroup $group): RedirectResponse
    {
        $room = $this->resolveRoomForGroup($group);

        DB::transaction(function () use ($group, $room) {
            $room->refresh();
            $group->refresh();

            $group->presentation_status = 'completed';
            $group->actual_end_time = now();

            if (array_key_exists('is_no_show', $group->getAttributes())) {
                $group->is_no_show = false;
            }

            $group->save();

            $room->room_status = 'waiting';
            $room->save();

            $this->recalculateAdjustedTimes($room->fresh());
        });

        return $this->backToMonitoring($room, 'Presentation completed.');
    }

    public function resumePresentation(Request $request, ResearchGroup $group): RedirectResponse
    {
        $room = $this->resolveRoomForGroup($group);

        DB::transaction(function () use ($group, $room) {
            $room->refresh();
            $group->refresh();

            if (!$group->actual_start_time) {
                $group->actual_start_time = now();
            }

            $group->presentation_status = 'ongoing';
            $group->save();

            $room->room_status = 'ongoing';
            $room->save();

            $this->recalculateAdjustedTimes($room->fresh());
        });

        return $this->backToMonitoring($room, 'Delayed presentation resumed.');
    }

    protected function getRoomQueue(Room $room): Collection
    {
        return $room->researchGroups()
            ->with(['groupMembers', 'leader'])
            ->orderBy('queue_number')
            ->orderBy('id')
            ->get();
    }

    protected function resolveRoomForGroup(ResearchGroup $group): Room
    {
        return Room::query()
            ->whereKey($group->assigned_room_id)
            ->firstOrFail();
    }

    protected function resolveNextPreviewGroup(
        Collection $queueGroups,
        ?ResearchGroup $currentGroup,
        ?ResearchGroup $recommendedGroup,
        ?ResearchGroup $continueGroup,
        string $today
    ): ?ResearchGroup {
        if ($currentGroup) {
            foreach ($queueGroups as $group) {
                if (
                    $group->id !== $currentGroup->id &&
                    in_array($group->presentation_status, ['queued', 'no_show'], true) &&
                    $group->scheduled_datetime &&
                    Carbon::parse($group->scheduled_datetime)->toDateString() === $today
                ) {
                    return $group;
                }
            }

            foreach ($queueGroups as $group) {
                if (
                    $group->id !== $currentGroup->id &&
                    in_array($group->presentation_status, ['queued', 'no_show'], true)
                ) {
                    return $group;
                }
            }

            return null;
        }

        if ($recommendedGroup) {
            $found = false;

            foreach ($queueGroups as $group) {
                if ($found &&
                    in_array($group->presentation_status, ['queued', 'no_show'], true) &&
                    $group->scheduled_datetime &&
                    Carbon::parse($group->scheduled_datetime)->toDateString() === $today
                ) {
                    return $group;
                }

                if ($group->id === $recommendedGroup->id) {
                    $found = true;
                }
            }
        }

        if ($continueGroup) {
            $found = false;

            foreach ($queueGroups as $group) {
                if ($found && in_array($group->presentation_status, ['queued', 'no_show'], true)) {
                    return $group;
                }

                if ($group->id === $continueGroup->id) {
                    $found = true;
                }
            }
        }

        return null;
    }

    protected function normalizeQueueNumbers(Room $room): void
    {
        $groups = $room->researchGroups()
            ->orderBy('queue_number')
            ->orderBy('id')
            ->get();

        foreach ($groups as $index => $group) {
            $newQueueNumber = $index + 1;

            if ((int) $group->queue_number !== $newQueueNumber) {
                $group->queue_number = $newQueueNumber;
                $group->save();
            }
        }
    }

    protected function recalculateAdjustedTimes(Room $room): void
    {
        $room->loadMissing([
            'presentationSetup',
            'researchGroups' => function ($query) {
                $query->orderBy('queue_number')->orderBy('id');
            },
        ]);

        $setup = $room->presentationSetup;
        $groups = $room->researchGroups;

        if ($groups->isEmpty()) {
            return;
        }

        $baseTime = $room->actual_start_time
            ? Carbon::parse($room->actual_start_time)
            : $this->determineInitialBaseTime($groups);

        $duration = (int) ($setup->duration_per_group ?? 0);
        $runningTime = $baseTime->copy();

        foreach ($groups as $group) {
            if ($group->presentation_status === 'completed') {
                $completedStart = $group->actual_start_time
                    ? Carbon::parse($group->actual_start_time)
                    : ($group->adjusted_datetime ? Carbon::parse($group->adjusted_datetime) : $runningTime->copy());

                $group->adjusted_datetime = $completedStart;

                if ($group->actual_end_time) {
                    $runningTime = Carbon::parse($group->actual_end_time);
                } else {
                    $runningTime = $completedStart->copy()->addMinutes($duration);
                }

                $group->save();
                continue;
            }

            if (in_array($group->presentation_status, ['ongoing', 'delayed'], true)) {
                $activeStart = $group->actual_start_time
                    ? Carbon::parse($group->actual_start_time)
                    : $runningTime->copy();

                $group->adjusted_datetime = $activeStart;
                $group->save();

                $runningTime = $activeStart->copy()->addMinutes($duration);
                continue;
            }

            $group->adjusted_datetime = $runningTime->copy();
            $group->save();

            $runningTime = $runningTime->copy()->addMinutes($duration);
        }
    }

    protected function determineInitialBaseTime(Collection $groups): Carbon
    {
        $firstScheduled = $groups
            ->pluck('scheduled_datetime')
            ->filter()
            ->sort()
            ->first();

        return $firstScheduled
            ? Carbon::parse($firstScheduled)
            : now();
    }

    protected function backToMonitoring(Room $room, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.monitoring.index', [
                'setup_id' => $room->presentation_setup_id,
                'room_id' => $room->id,
            ])
            ->with('success', $message);
    }
}