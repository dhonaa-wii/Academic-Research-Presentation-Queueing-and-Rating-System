<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\GroupMember;
use App\Models\PresentationSetup;
use App\Models\ResearchGroup;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentPortalController extends Controller
{
    public function welcome()
    {
        return view('welcome');
    }

    public function index()
    {
        $presentationSetups = PresentationSetup::query()
            ->with('category')
            ->whereHas('category')
            ->where('registration_status', 'open')
            ->orderBy('start_date')
            ->orderBy('day_start_time')
            ->get();

        return view('student.index', compact('presentationSetups'));
    }

    public function showCategoryForm(PresentationSetup $presentationSetup)
    {
        $presentationSetup->load([
            'category',
            'rooms' => function ($query) {
                $query->orderBy('display_order')->orderBy('id');
            },
        ]);

        return view('student.category-form', compact('presentationSetup'));
    }

    public function register(Request $request, PresentationSetup $presentationSetup)
    {
        if ($presentationSetup->registration_status !== 'open') {
            return back()->withErrors([
                'registration' => 'Registration for this presentation setup is already closed.',
            ])->withInput();
        }

        $presentationSetup->load([
            'rooms' => function ($query) {
                $query->orderBy('display_order')->orderBy('id');
            },
            'presentationDays' => function ($query) {
                $query->orderBy('schedule_date')->orderBy('id');
            },
        ]);

        if ($presentationSetup->rooms->isEmpty()) {
            return back()->withErrors([
                'registration' => 'Registration is currently unavailable because no rooms are configured yet.',
            ])->withInput();
        }

        if ($presentationSetup->presentationDays->isEmpty()) {
            return back()->withErrors([
                'registration' => 'Registration is currently unavailable because no presentation days are configured yet.',
            ])->withInput();
        }

        $durationPerGroup = (int) $presentationSetup->duration_per_group;

        if ($durationPerGroup <= 0) {
            return back()->withErrors([
                'registration' => 'Registration is currently unavailable because the duration per group is invalid.',
            ])->withInput();
        }

        $maxMembers = max(1, (int) ($presentationSetup->max_members_per_group ?? 1));

        $rules = [
            'project_title' => ['required', 'string', 'max:255'],
            'leader_name' => ['required', 'string', 'max:255'],
            'leader_section' => ['required', 'string', 'max:255'],
        ];

        if ($presentationSetup->requires_technical_adviser) {
            $rules['technical_adviser_name'] = ['required', 'string', 'max:255'];
        } else {
            $rules['technical_adviser_name'] = ['nullable', 'string', 'max:255'];
        }

        for ($i = 1; $i < $maxMembers; $i++) {
            $rules["members.$i.name"] = ['nullable', 'string', 'max:255'];
            $rules["members.$i.section"] = ['nullable', 'string', 'max:255'];
        }

        $messages = [
            'project_title.required' => 'The project title field is required.',
            'leader_name.required' => 'The leader name field is required.',
            'leader_section.required' => 'The leader section field is required.',
            'technical_adviser_name.required' => 'The technical adviser field is required.',
        ];

        $validated = $request->validate($rules, $messages);

        $members = $validated['members'] ?? [];

        foreach ($members as $index => $member) {
            $displayNumber = $index;

            $name = trim($member['name'] ?? '');
            $section = trim($member['section'] ?? '');

            if ($name !== '' && $section === '') {
                return back()->withErrors([
                    "members.$index.section" => "Member {$displayNumber} section is required when member name is provided.",
                ])->withInput();
            }

            if ($name === '' && $section !== '') {
                return back()->withErrors([
                    "members.$index.name" => "Member {$displayNumber} name is required when member section is provided.",
                ])->withInput();
            }
        }

        try {
            DB::transaction(function () use ($validated, $presentationSetup, $members) {
                $rooms = $presentationSetup->rooms->values();
                $days = $presentationSetup->presentationDays->values();
                $durationPerGroup = (int) $presentationSetup->duration_per_group;

                $slotsByRoom = $this->buildRoomSlots($rooms, $days, $durationPerGroup);
                $occupiedSlotsByRoom = $this->getOccupiedSlotsByRoom($presentationSetup->id);
                $nextAssignment = $this->resolveNextAvailableAssignment($rooms, $slotsByRoom, $occupiedSlotsByRoom, $presentationSetup->id);

                if (!$nextAssignment) {
                    throw new \RuntimeException('Registration failed because all available presentation slots are already occupied.');
                }

                $researchGroup = ResearchGroup::create([
                    'presentation_setup_id' => $presentationSetup->id,
                    'project_title' => $validated['project_title'],
                    'technical_adviser_name' => $validated['technical_adviser_name'] ?? null,
                    'assigned_room_id' => $nextAssignment['room_id'],
                    'queue_number' => $nextAssignment['queue_number'],
                    'scheduled_datetime' => $nextAssignment['scheduled_datetime'],
                    'presentation_status' => 'queued',
                    'registered_at' => now(),
                ]);

                GroupMember::create([
                    'research_group_id' => $researchGroup->id,
                    'member_name' => $validated['leader_name'],
                    'member_section' => $validated['leader_section'],
                    'is_leader' => true,
                ]);

                foreach ($members as $member) {
                    $name = trim($member['name'] ?? '');
                    $section = trim($member['section'] ?? '');

                    if ($name === '' && $section === '') {
                        continue;
                    }

                    GroupMember::create([
                        'research_group_id' => $researchGroup->id,
                        'member_name' => $name,
                        'member_section' => $section,
                        'is_leader' => false,
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors([
                'registration' => $e->getMessage(),
            ])->withInput();
        }

        return redirect()
            ->route('student.category.form', $presentationSetup)
            ->with('success', 'Research group registration submitted successfully and automatically added to the queue.');
    }

    public function showSchedule(Request $request, PresentationSetup $presentationSetup)
    {
        $presentationSetup->load([
            'category',
            'rooms' => function ($query) {
                $query->orderBy('display_order')->orderBy('id');
            },
        ]);

        $rooms = $presentationSetup->rooms;
        $selectedRoom = null;
        $roomQueue = collect();
        $searchedGroup = null;
        $roomCardRoom = null;
        $currentPresenter = null;
        $nextPresenter = null;
        $search = trim((string) $request->query('search', ''));

        if ($rooms->isNotEmpty()) {
            $selectedRoom = $rooms->firstWhere('id', $request->integer('room')) ?? $rooms->first();

            $roomQueue = ResearchGroup::query()
                ->where('presentation_setup_id', $presentationSetup->id)
                ->where('assigned_room_id', $selectedRoom->id)
                ->with([
                    'groupMembers',
                    'leader',
                    'assignedRoom',
                ])
                ->orderBy('queue_number')
                ->orderBy('id')
                ->get();

            $roomCardRoom = $selectedRoom;

            $currentPresenter = $roomQueue->first(function ($group) {
                return in_array($group->presentation_status, ['ongoing', 'delayed'], true);
            });

            $nextPresenter = $this->resolveStudentNextPresenter($roomQueue, $currentPresenter);
        }

        if ($search !== '') {
            $searchedGroup = ResearchGroup::query()
                ->where('presentation_setup_id', $presentationSetup->id)
                ->whereHas('leader', function ($query) use ($search) {
                    $query->where('member_name', 'like', '%' . $search . '%');
                })
                ->with([
                    'groupMembers',
                    'leader',
                    'assignedRoom',
                ])
                ->orderBy('queue_number')
                ->orderBy('id')
                ->first();

            if ($searchedGroup && $searchedGroup->assignedRoom) {
                $roomCardRoom = $searchedGroup->assignedRoom;

                $cardRoomQueue = ResearchGroup::query()
                    ->where('presentation_setup_id', $presentationSetup->id)
                    ->where('assigned_room_id', $searchedGroup->assigned_room_id)
                    ->with([
                        'groupMembers',
                        'leader',
                        'assignedRoom',
                    ])
                    ->orderBy('queue_number')
                    ->orderBy('id')
                    ->get();

                $currentPresenter = $cardRoomQueue->first(function ($group) {
                    return in_array($group->presentation_status, ['ongoing', 'delayed'], true);
                });

                $nextPresenter = $this->resolveStudentNextPresenter($cardRoomQueue, $currentPresenter);

                if (!$request->filled('room') && $selectedRoom && $searchedGroup->assigned_room_id !== $selectedRoom->id) {
                    $selectedRoom = $searchedGroup->assignedRoom;
                    $roomQueue = $cardRoomQueue;
                }
            }
        }

        return view('student.schedule', compact(
            'presentationSetup',
            'rooms',
            'selectedRoom',
            'roomQueue',
            'search',
            'searchedGroup',
            'roomCardRoom',
            'currentPresenter',
            'nextPresenter'
        ));
    }

    protected function resolveStudentNextPresenter($roomQueue, $currentPresenter)
    {
        if ($currentPresenter) {
            $foundCurrent = false;

            foreach ($roomQueue as $group) {
                if ($foundCurrent && in_array($group->presentation_status, ['queued', 'no_show'], true)) {
                    return $group;
                }

                if ($group->id === $currentPresenter->id) {
                    $foundCurrent = true;
                }
            }
        }

        return $roomQueue->first(function ($group) {
            return in_array($group->presentation_status, ['queued', 'no_show'], true);
        });
    }

    private function buildRoomSlots($rooms, $days, int $durationPerGroup): array
    {
        $slotsByRoom = [];

        foreach ($rooms as $room) {
            $slotsByRoom[$room->id] = [];
        }

        foreach ($days as $day) {
            $dayDate = Carbon::parse($day->schedule_date)->format('Y-m-d');
            $startDateTime = Carbon::parse($dayDate . ' ' . $this->normalizeTime($day->planned_start_time));
            $endDateTime = Carbon::parse($dayDate . ' ' . $this->normalizeTime($day->planned_end_time));

            if ($startDateTime->gte($endDateTime)) {
                continue;
            }

            foreach ($rooms as $room) {
                $currentSlotTime = $startDateTime->copy();

                while ($currentSlotTime->copy()->addMinutes($durationPerGroup)->lte($endDateTime)) {
                    $slotsByRoom[$room->id][] = [
                        'room_id' => $room->id,
                        'schedule_date' => $dayDate,
                        'scheduled_datetime' => $currentSlotTime->format('Y-m-d H:i:s'),
                    ];

                    $currentSlotTime->addMinutes($durationPerGroup);
                }
            }
        }

        return $slotsByRoom;
    }

    private function getOccupiedSlotsByRoom(int $presentationSetupId): array
    {
        $occupiedSlotsByRoom = [];

        $groups = ResearchGroup::query()
            ->where('presentation_setup_id', $presentationSetupId)
            ->whereNotNull('assigned_room_id')
            ->whereNotNull('scheduled_datetime')
            ->get(['assigned_room_id', 'scheduled_datetime']);

        foreach ($groups as $group) {
            $roomId = (int) $group->assigned_room_id;
            $scheduledDateTime = optional($group->scheduled_datetime)->format('Y-m-d H:i:s');

            if (!$roomId || !$scheduledDateTime) {
                continue;
            }

            if (!isset($occupiedSlotsByRoom[$roomId])) {
                $occupiedSlotsByRoom[$roomId] = [];
            }

            $occupiedSlotsByRoom[$roomId][] = $scheduledDateTime;
        }

        return $occupiedSlotsByRoom;
    }

    private function resolveNextAvailableAssignment($rooms, array $slotsByRoom, array $occupiedSlotsByRoom, int $presentationSetupId): ?array
    {
        $roomQueueCounters = [];

        foreach ($rooms as $room) {
            $roomQueueCounters[$room->id] = (int) ResearchGroup::query()
                ->where('presentation_setup_id', $presentationSetupId)
                ->where('assigned_room_id', $room->id)
                ->max('queue_number');
        }

        $roomOrder = $rooms->pluck('id')->values()->all();
        $roomCount = count($roomOrder);

        if ($roomCount === 0) {
            return null;
        }

        $globalSlots = [];

        foreach ($roomOrder as $roomIndex => $roomId) {
            foreach (($slotsByRoom[$roomId] ?? []) as $slotIndex => $slot) {
                $globalSlots[] = [
                    'room_id' => $roomId,
                    'room_index' => $roomIndex,
                    'slot_index' => $slotIndex,
                    'scheduled_datetime' => $slot['scheduled_datetime'],
                ];
            }
        }

        usort($globalSlots, function ($a, $b) {
            if ($a['slot_index'] === $b['slot_index']) {
                return $a['room_index'] <=> $b['room_index'];
            }

            return $a['slot_index'] <=> $b['slot_index'];
        });

        foreach ($globalSlots as $slot) {
            $roomId = $slot['room_id'];
            $scheduledDateTime = $slot['scheduled_datetime'];

            $isOccupied = in_array($scheduledDateTime, $occupiedSlotsByRoom[$roomId] ?? [], true);

            if ($isOccupied) {
                continue;
            }

            $roomQueueCounters[$roomId]++;

            return [
                'room_id' => $roomId,
                'queue_number' => $roomQueueCounters[$roomId],
                'scheduled_datetime' => $scheduledDateTime,
            ];
        }

        return null;
    }

    private function normalizeTime(?string $time): string
    {
        if (!$time) {
            return '00:00:00';
        }

        return strlen($time) === 5 ? $time . ':00' : $time;
    }
}