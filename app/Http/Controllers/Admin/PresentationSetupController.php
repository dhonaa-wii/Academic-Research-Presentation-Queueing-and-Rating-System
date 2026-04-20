<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Panelist;
use App\Models\PresentationDay;
use App\Models\PresentationSetup;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PresentationSetupController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('name')->get();
        $existingPanelists = Panelist::orderBy('full_name')->get();

        $setups = PresentationSetup::with([
            'category',
            'rooms.panelists',
            'presentationDays',
            'researchGroups',
        ])->latest()->get();

        $capacityData = null;

        if ($setups->isNotEmpty()) {
            $latestSetup = $setups->first();
            $capacityData = $this->buildCapacityData($latestSetup);
        }

        return view('admin.presentation-setup.index', [
            'categories' => $categories,
            'existingPanelists' => $existingPanelists,
            'setups' => $setups,
            'editingSetup' => null,
            'editingData' => null,
            'capacityData' => $capacityData,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateSetup($request);

        DB::transaction(function () use ($validated, $request) {
            $category = $this->resolveCategory($validated);

            $setup = PresentationSetup::create([
                'category_id' => $category->id,
                'created_by' => $request->user()->id,

                'presentation_date' => null,
                'start_time' => null,
                'end_time' => null,

                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'day_start_time' => $validated['day_start_time'],
                'day_end_time' => $validated['day_end_time'],
                'duration_per_group' => $validated['duration_per_group'],

                'max_members_per_group' => $validated['max_members_per_group'],
                'requires_technical_adviser' => $validated['requires_technical_adviser'],
                'registration_status' => $validated['registration_status'],
                'schedule_status' => $validated['schedule_status'],
            ]);

            $this->syncPresentationDays($setup, $validated);
            $this->syncRoomsAndPanelists($setup, $validated['rooms']);
        });

        return redirect()
            ->route('admin.presentation-setup.index')
            ->with('success', 'Presentation setup created successfully.');
    }

    public function edit(PresentationSetup $presentationSetup)
    {
        $categories = Category::orderBy('name')->get();
        $existingPanelists = Panelist::orderBy('full_name')->get();

        $setups = PresentationSetup::with([
            'category',
            'rooms.panelists',
            'presentationDays',
            'researchGroups',
        ])->latest()->get();

        $presentationSetup->load([
            'rooms.panelists',
            'category',
            'presentationDays',
            'researchGroups',
        ]);

        return view('admin.presentation-setup.index', [
            'categories' => $categories,
            'existingPanelists' => $existingPanelists,
            'setups' => $setups,
            'editingSetup' => $presentationSetup,
            'editingData' => $this->formatSetupForEditing($presentationSetup),
            'capacityData' => $this->buildCapacityData($presentationSetup),
        ]);
    }

    public function update(Request $request, PresentationSetup $presentationSetup)
    {
        $validated = $this->validateSetup($request, $presentationSetup);

        DB::transaction(function () use ($validated, $presentationSetup) {
            $category = $this->resolveCategory($validated);

            $presentationSetup->update([
                'category_id' => $category->id,

                'presentation_date' => null,
                'start_time' => null,
                'end_time' => null,

                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'day_start_time' => $validated['day_start_time'],
                'day_end_time' => $validated['day_end_time'],
                'duration_per_group' => $validated['duration_per_group'],

                'max_members_per_group' => $validated['max_members_per_group'],
                'requires_technical_adviser' => $validated['requires_technical_adviser'],
                'registration_status' => $validated['registration_status'],
                'schedule_status' => $validated['schedule_status'],
            ]);

            $presentationSetup->presentationDays()->delete();

            $presentationSetup->load('rooms.panelists');
            foreach ($presentationSetup->rooms as $room) {
                $room->panelists()->detach();
                $room->delete();
            }

            $this->syncPresentationDays($presentationSetup, $validated);
            $this->syncRoomsAndPanelists($presentationSetup, $validated['rooms']);
        });

        return redirect()
            ->route('admin.presentation-setup.index')
            ->with('success', 'Presentation setup updated successfully.');
    }

    public function destroy(PresentationSetup $presentationSetup)
    {
        DB::transaction(function () use ($presentationSetup) {
            $presentationSetup->load(['rooms.panelists', 'presentationDays']);

            foreach ($presentationSetup->rooms as $room) {
                $room->panelists()->detach();
                $room->delete();
            }

            $presentationSetup->presentationDays()->delete();
            $presentationSetup->delete();
        });

        return redirect()
            ->route('admin.presentation-setup.index')
            ->with('success', 'Presentation setup deleted successfully.');
    }

    private function validateSetup(Request $request, ?PresentationSetup $presentationSetup = null): array
    {
        $categoryNameRule = Rule::unique('categories', 'name');

        return $request->validate([
            'category_option' => ['required', Rule::in(['existing', 'new'])],
            'existing_category_id' => ['nullable', 'required_if:category_option,existing', 'exists:categories,id'],
            'new_category_name' => ['nullable', 'required_if:category_option,new', 'string', 'max:255', $categoryNameRule],
            'new_category_description' => ['nullable', 'string'],

            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'day_start_time' => ['required'],
            'day_end_time' => ['required', 'after:day_start_time'],
            'duration_per_group' => ['required', 'integer', 'min:1'],

            'max_members_per_group' => ['required', 'integer', 'min:1', 'max:10'],
            'requires_technical_adviser' => ['required', 'boolean'],
            'registration_status' => ['required', Rule::in(['open', 'closed'])],
            'schedule_status' => ['required', Rule::in(['draft', 'finalized', 'ongoing', 'completed'])],

            'rooms' => ['required', 'array', 'min:1'],
            'rooms.*.room_name' => ['required', 'string', 'max:255'],
            'rooms.*.display_order' => ['nullable', 'integer', 'min:1'],
            'rooms.*.room_status' => ['required', Rule::in(['not_started', 'ongoing', 'delayed', 'finished'])],

            'rooms.*.existing_panelist_ids' => ['nullable', 'array'],
            'rooms.*.existing_panelist_ids.*' => ['nullable', 'exists:panelists,id'],

            'rooms.*.new_panelists' => ['nullable', 'array'],
            'rooms.*.new_panelists.*.full_name' => ['nullable', 'string', 'max:255'],
            'rooms.*.new_panelists.*.email' => ['nullable', 'email', 'max:255'],
            'rooms.*.new_panelists.*.access_code' => ['nullable', 'string', 'max:50'],
            'rooms.*.new_panelists.*.status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
    }

    private function resolveCategory(array $validated): Category
    {
        if ($validated['category_option'] === 'new') {
            return Category::create([
                'name' => $validated['new_category_name'],
                'description' => $validated['new_category_description'] ?? null,
                'status' => 'active',
            ]);
        }

        return Category::findOrFail($validated['existing_category_id']);
    }

    private function syncPresentationDays(PresentationSetup $setup, array $validated): void
    {
        $currentDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);

        while ($currentDate->lte($endDate)) {
            PresentationDay::create([
                'presentation_setup_id' => $setup->id,
                'schedule_date' => $currentDate->toDateString(),
                'planned_start_time' => $validated['day_start_time'],
                'planned_end_time' => $validated['day_end_time'],
                'day_status' => 'not_started',
            ]);

            $currentDate->addDay();
        }
    }

    private function syncRoomsAndPanelists(PresentationSetup $setup, array $rooms): void
    {
        foreach ($rooms as $index => $roomData) {
            $room = Room::create([
                'presentation_setup_id' => $setup->id,
                'room_name' => $roomData['room_name'],
                'room_status' => $roomData['room_status'],
                'display_order' => $roomData['display_order'] ?? ($index + 1),
            ]);

            $panelistIds = collect($roomData['existing_panelist_ids'] ?? [])
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if (!empty($roomData['new_panelists'])) {
                foreach ($roomData['new_panelists'] as $newPanelist) {
                    $hasAnyValue =
                        !empty($newPanelist['full_name']) ||
                        !empty($newPanelist['email']) ||
                        !empty($newPanelist['access_code']);

                    if (!$hasAnyValue) {
                        continue;
                    }

                    $panelist = Panelist::create([
                        'full_name' => $newPanelist['full_name'] ?? null,
                        'email' => $newPanelist['email'] ?? null,
                        'access_code' => !empty($newPanelist['access_code'])
                            ? $newPanelist['access_code']
                            : $this->generateAccessCode(),
                        'status' => $newPanelist['status'] ?? 'active',
                    ]);

                    $panelistIds[] = $panelist->id;
                }
            }

            $panelistIds = array_values(array_unique($panelistIds));

            if (!empty($panelistIds)) {
                $room->panelists()->sync($panelistIds);
            }
        }
    }

    private function formatSetupForEditing(PresentationSetup $setup): array
    {
        return [
            'category_option' => 'existing',
            'existing_category_id' => $setup->category_id,
            'new_category_name' => '',
            'new_category_description' => '',

            'start_date' => optional($setup->start_date)->format('Y-m-d'),
            'end_date' => optional($setup->end_date)->format('Y-m-d'),
            'day_start_time' => $setup->day_start_time,
            'day_end_time' => $setup->day_end_time,
            'duration_per_group' => $setup->duration_per_group,

            'max_members_per_group' => $setup->max_members_per_group,
            'requires_technical_adviser' => (string) (int) $setup->requires_technical_adviser,
            'registration_status' => $setup->registration_status,
            'schedule_status' => $setup->schedule_status,

            'rooms' => $setup->rooms
                ->sortBy('display_order')
                ->values()
                ->map(function ($room) {
                    return [
                        'room_name' => $room->room_name,
                        'display_order' => $room->display_order,
                        'room_status' => $room->room_status,
                        'existing_panelist_ids' => $room->panelists
                            ->pluck('id')
                            ->map(fn ($id) => (string) $id)
                            ->values()
                            ->all(),
                        'new_panelists' => [],
                    ];
                })
                ->all(),
        ];
    }

    private function buildCapacityData(PresentationSetup $setup): array
    {
        $setup->loadMissing(['presentationDays', 'rooms']);

        $daysCount = $setup->presentationDays->count();
        $roomsCount = $setup->rooms->count();

        $startTime = Carbon::createFromFormat('H:i:s', $this->normalizeTime($setup->day_start_time));
        $endTime = Carbon::createFromFormat('H:i:s', $this->normalizeTime($setup->day_end_time));

        $availableMinutesPerDay = max(0, $startTime->diffInMinutes($endTime, false));
        $durationPerGroup = max(1, (int) $setup->duration_per_group);

        $slotsPerRoomPerDay = (int) floor($availableMinutesPerDay / $durationPerGroup);
        $totalCapacity = $slotsPerRoomPerDay * $roomsCount * $daysCount;

        $registeredGroupsCount = $setup->researchGroups()->count();
        $remainingSlots = $totalCapacity - $registeredGroupsCount;
        $isInsufficient = $remainingSlots < 0;

        $neededExtraSlots = $isInsufficient ? abs($remainingSlots) : 0;
        $suggestions = [];

        if ($isInsufficient) {
            $extraDaysNeeded = ($roomsCount > 0 && $slotsPerRoomPerDay > 0)
                ? (int) ceil($neededExtraSlots / ($roomsCount * $slotsPerRoomPerDay))
                : null;

            $extraRoomsNeeded = ($daysCount > 0 && $slotsPerRoomPerDay > 0)
                ? (int) ceil($neededExtraSlots / ($daysCount * $slotsPerRoomPerDay))
                : null;

            $extraMinutesNeededPerRoom = $neededExtraSlots * $durationPerGroup;
            $extraHoursNeededPerRoom = (int) ceil($extraMinutesNeededPerRoom / 60);

            if ($extraDaysNeeded !== null && $extraDaysNeeded > 0) {
                $suggestions[] = 'Add ' . $extraDaysNeeded . ' more day(s).';
            }

            if ($extraRoomsNeeded !== null && $extraRoomsNeeded > 0) {
                $suggestions[] = 'Add ' . $extraRoomsNeeded . ' more room(s).';
            }

            if ($extraHoursNeededPerRoom > 0) {
                $suggestions[] = 'Extend daily time by around ' . $extraHoursNeededPerRoom . ' hour(s) per room.';
            }
        }

        return [
            'setup_id' => $setup->id,
            'days_count' => $daysCount,
            'rooms_count' => $roomsCount,
            'available_minutes_per_day' => $availableMinutesPerDay,
            'duration_per_group' => $durationPerGroup,
            'slots_per_room_per_day' => $slotsPerRoomPerDay,
            'total_capacity' => $totalCapacity,
            'registered_groups_count' => $registeredGroupsCount,
            'remaining_slots' => $remainingSlots,
            'is_insufficient' => $isInsufficient,
            'suggestions' => $suggestions,
        ];
    }

    private function normalizeTime(?string $time): string
    {
        if (!$time) {
            return '00:00:00';
        }

        return strlen($time) === 5 ? $time . ':00' : $time;
    }

    private function generateAccessCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (Panelist::where('access_code', $code)->exists());

        return $code;
    }
}