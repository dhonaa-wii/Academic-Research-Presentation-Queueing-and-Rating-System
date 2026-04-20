<?php

namespace App\Http\Controllers\Panelist;

use App\Http\Controllers\Controller;
use App\Models\Panelist;
use App\Models\ResearchGroup;
use Illuminate\Http\Request;

class RoomActionController extends Controller
{
    protected function getPanelistOrRedirect(Request $request)
    {
        $panelist = Panelist::with('rooms')->find(session('panelist_id'));

        if (!$panelist) {
            $request->session()->forget(['panelist_id', 'panelist_name']);

            return redirect()
                ->route('panelist.login')
                ->with('error', 'Your session is invalid. Please log in again.');
        }

        return $panelist;
    }

    protected function getAssignedRoom($panelist)
    {
        return $panelist->rooms()->first();
    }

    public function startRoom(Request $request)
    {
        $panelist = $this->getPanelistOrRedirect($request);
        if (!$panelist instanceof Panelist) {
            return $panelist;
        }

        $room = $this->getAssignedRoom($panelist);

        if (!$room) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No assigned room found for this panelist.');
        }

        if (in_array($room->room_status, ['finished', 'day_closed'])) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'This room can no longer be started.');
        }

        $room->update([
            'room_status' => 'waiting',
        ]);

        return redirect()
            ->route('panelist.dashboard')
            ->with('success', 'Room started successfully.');
    }

    public function startPresentation(Request $request)
    {
        $panelist = $this->getPanelistOrRedirect($request);
        if (!$panelist instanceof Panelist) {
            return $panelist;
        }

        $room = $this->getAssignedRoom($panelist);

        if (!$room) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No assigned room found for this panelist.');
        }

        if (in_array($room->room_status, ['day_closed', 'finished'])) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'This room is already closed.');
        }

        $currentGroup = ResearchGroup::query()
            ->where('assigned_room_id', $room->id)
            ->whereIn('presentation_status', ['ongoing', 'delayed'])
            ->orderByRaw("CASE WHEN presentation_status = 'ongoing' THEN 0 ELSE 1 END")
            ->first();

        if ($currentGroup) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'There is already an active presentation in this room.');
        }

        $today = now()->toDateString();

        $nextGroup = ResearchGroup::query()
            ->where('assigned_room_id', $room->id)
            ->where('presentation_status', 'queued')
            ->whereDate('scheduled_datetime', $today)
            ->orderBy('scheduled_datetime')
            ->orderBy('queue_number')
            ->first();

        if (!$nextGroup) {
            $nextGroup = ResearchGroup::query()
                ->where('assigned_room_id', $room->id)
                ->where('presentation_status', 'queued')
                ->orderByRaw('CASE WHEN scheduled_datetime IS NULL THEN 1 ELSE 0 END')
                ->orderBy('scheduled_datetime')
                ->orderBy('queue_number')
                ->first();
        }

        if (!$nextGroup) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No queued group is available to start.');
        }

        $nextGroup->update([
            'presentation_status' => 'ongoing',
        ]);

        $room->update([
            'room_status' => 'ongoing',
        ]);

        return redirect()
            ->route('panelist.dashboard')
            ->with('success', 'Presentation started successfully.');
    }

    public function markDelayed(Request $request)
    {
        $panelist = $this->getPanelistOrRedirect($request);
        if (!$panelist instanceof Panelist) {
            return $panelist;
        }

        $room = $this->getAssignedRoom($panelist);

        if (!$room) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No assigned room found for this panelist.');
        }

        $currentGroup = ResearchGroup::query()
            ->where('assigned_room_id', $room->id)
            ->where('presentation_status', 'ongoing')
            ->first();

        if (!$currentGroup) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No ongoing presentation found to delay.');
        }

        $currentGroup->update([
            'presentation_status' => 'delayed',
        ]);

        $room->update([
            'room_status' => 'delayed',
        ]);

        return redirect()
            ->route('panelist.dashboard')
            ->with('success', 'Presentation marked as delayed.');
    }

    public function resumePresentation(Request $request)
    {
        $panelist = $this->getPanelistOrRedirect($request);
        if (!$panelist instanceof Panelist) {
            return $panelist;
        }

        $room = $this->getAssignedRoom($panelist);

        if (!$room) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No assigned room found for this panelist.');
        }

        if (in_array($room->room_status, ['day_closed', 'finished'])) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'This room is already closed.');
        }

        $delayedGroup = ResearchGroup::query()
            ->where('assigned_room_id', $room->id)
            ->where('presentation_status', 'delayed')
            ->orderBy('scheduled_datetime')
            ->orderBy('queue_number')
            ->first();

        if (!$delayedGroup) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No delayed presentation found to resume.');
        }

        $hasOngoing = ResearchGroup::query()
            ->where('assigned_room_id', $room->id)
            ->where('presentation_status', 'ongoing')
            ->exists();

        if ($hasOngoing) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'There is already an ongoing presentation in this room.');
        }

        $delayedGroup->update([
            'presentation_status' => 'ongoing',
        ]);

        $room->update([
            'room_status' => 'ongoing',
        ]);

        return redirect()
            ->route('panelist.dashboard')
            ->with('success', 'Delayed presentation resumed successfully.');
    }

    public function markNoShow(Request $request)
    {
        $panelist = $this->getPanelistOrRedirect($request);
        if (!$panelist instanceof Panelist) {
            return $panelist;
        }

        $room = $this->getAssignedRoom($panelist);

        if (!$room) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No assigned room found for this panelist.');
        }

        $currentGroup = ResearchGroup::query()
            ->where('assigned_room_id', $room->id)
            ->whereIn('presentation_status', ['ongoing', 'delayed'])
            ->orderByRaw("CASE WHEN presentation_status = 'ongoing' THEN 0 ELSE 1 END")
            ->first();

        if (!$currentGroup) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No active presentation found to mark as no show.');
        }

        $currentGroup->update([
            'presentation_status' => 'no_show',
        ]);

        $room->update([
            'room_status' => 'waiting',
        ]);

        return redirect()
            ->route('panelist.dashboard')
            ->with('success', 'Group marked as no show.');
    }

    public function completePresentation(Request $request)
    {
        $panelist = $this->getPanelistOrRedirect($request);
        if (!$panelist instanceof Panelist) {
            return $panelist;
        }

        $room = $this->getAssignedRoom($panelist);

        if (!$room) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No assigned room found for this panelist.');
        }

        $currentGroup = ResearchGroup::query()
            ->where('assigned_room_id', $room->id)
            ->whereIn('presentation_status', ['ongoing', 'delayed'])
            ->orderByRaw("CASE WHEN presentation_status = 'ongoing' THEN 0 ELSE 1 END")
            ->first();

        if (!$currentGroup) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No active presentation found to complete.');
        }

        $currentGroup->update([
            'presentation_status' => 'completed',
        ]);

        $room->update([
            'room_status' => 'waiting',
        ]);

        return redirect()
            ->route('panelist.dashboard')
            ->with('success', 'Presentation completed successfully.');
    }

    public function finishDay(Request $request)
    {
        $panelist = $this->getPanelistOrRedirect($request);
        if (!$panelist instanceof Panelist) {
            return $panelist;
        }

        $room = $this->getAssignedRoom($panelist);

        if (!$room) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No assigned room found for this panelist.');
        }

        $hasActivePresentation = ResearchGroup::query()
            ->where('assigned_room_id', $room->id)
            ->whereIn('presentation_status', ['ongoing', 'delayed'])
            ->exists();

        if ($hasActivePresentation) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'Cannot finish day while a presentation is still active.');
        }

        $room->update([
            'room_status' => 'day_closed',
        ]);

        return redirect()
            ->route('panelist.dashboard')
            ->with('success', 'Room day has been closed successfully.');
    }

    public function finishRoom(Request $request)
    {
        $panelist = $this->getPanelistOrRedirect($request);
        if (!$panelist instanceof Panelist) {
            return $panelist;
        }

        $room = $this->getAssignedRoom($panelist);

        if (!$room) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'No assigned room found for this panelist.');
        }

        $hasActivePresentation = ResearchGroup::query()
            ->where('assigned_room_id', $room->id)
            ->whereIn('presentation_status', ['ongoing', 'delayed'])
            ->exists();

        if ($hasActivePresentation) {
            return redirect()
                ->route('panelist.dashboard')
                ->with('error', 'Cannot finish room while a presentation is still active.');
        }

        $room->update([
            'room_status' => 'finished',
        ]);

        return redirect()
            ->route('panelist.dashboard')
            ->with('success', 'Room has been finished successfully.');
    }
}