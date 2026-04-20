@extends('layouts.admin')

@section('content')
@php
    $isEditMode = filled($editingSetup);
    $formAction = $isEditMode
        ? route('admin.presentation-setup.update', $editingSetup)
        : route('admin.presentation-setup.store');

    $formData = old() ?: ($editingData ?? []);
    
    $selectedCategoryOption = $formData['category_option'] ?? 'existing';
    $selectedExistingCategory = $formData['existing_category_id'] ?? '';
    $newCategoryName = $formData['new_category_name'] ?? '';
    $newCategoryDescription = $formData['new_category_description'] ?? '';

    $startDate = $formData['start_date'] ?? '';
    $endDate = $formData['end_date'] ?? '';
    $dayStartTime = $formData['day_start_time'] ?? '';
    $dayEndTime = $formData['day_end_time'] ?? '';
    $durationPerGroup = $formData['duration_per_group'] ?? 30;

    $maxMembersPerGroup = $formData['max_members_per_group'] ?? 3;
    $requiresTechnicalAdviser = (string) ($formData['requires_technical_adviser'] ?? '0');
    $registrationStatus = $formData['registration_status'] ?? 'open';
    $scheduleStatus = $formData['schedule_status'] ?? 'draft';
    $capacityData = $capacityData ?? null;
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    @if(session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3">
            <div class="font-semibold text-sm text-red-700 mb-2">Please fix the following:</div>
            <ul class="list-disc pl-5 text-sm text-red-600 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                {{ $isEditMode ? 'Edit Presentation Setup' : 'Presentation Setup' }}
            </h1>
            <p class="text-sm text-gray-500">
                Multi-day scheduling with inline rooms and panelists.
            </p>
        </div>

        @if($isEditMode)
            <a href="{{ route('admin.presentation-setup.index') }}"
               class="inline-flex items-center px-4 py-2 rounded-lg border text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cancel Edit
            </a>
        @endif
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <form action="{{ $formAction }}" method="POST" class="space-y-6">
                @csrf
                @if($isEditMode)
                    @method('PUT')
                @endif

                <div class="bg-white rounded-xl shadow-sm border p-5">
                    <h3 class="text-base font-semibold mb-4">Category</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-3">
                            <label class="flex items-center gap-2 text-sm">
                                <input
                                    type="radio"
                                    name="category_option"
                                    value="existing"
                                    {{ $selectedCategoryOption === 'existing' ? 'checked' : '' }}
                                    onchange="toggleCategoryFields()"
                                >
                                <span>Use Existing Category</span>
                            </label>

                            <label class="flex items-center gap-2 text-sm">
                                <input
                                    type="radio"
                                    name="category_option"
                                    value="new"
                                    {{ $selectedCategoryOption === 'new' ? 'checked' : '' }}
                                    onchange="toggleCategoryFields()"
                                >
                                <span>Create New Category</span>
                            </label>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <label class="block text-sm font-medium mb-1">Existing Category</label>
                                <select
                                    id="existing-category-field"
                                    name="existing_category_id"
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                >
                                    <option value="">Select Category</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ (string) $selectedExistingCategory === (string) $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-1">New Category Name</label>
                                <input
                                    id="new-category-name-field"
                                    type="text"
                                    name="new_category_name"
                                    value="{{ $newCategoryName }}"
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                    placeholder="e.g. Capstone / Research"
                                >
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-1">New Category Description</label>
                                <textarea
                                    id="new-category-description-field"
                                    name="new_category_description"
                                    rows="3"
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                    placeholder="Optional description"
                                >{{ $newCategoryDescription }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border p-5">
                    <h3 class="text-base font-semibold mb-4">Presentation Settings</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium mb-1">Start Date</label>
                            <input
                                type="date"
                                name="start_date"
                                value="{{ $startDate }}"
                                class="w-full rounded-lg border-gray-300 text-sm"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-1">End Date</label>
                            <input
                                type="date"
                                name="end_date"
                                value="{{ $endDate }}"
                                class="w-full rounded-lg border-gray-300 text-sm"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-1">Day Start Time</label>
                            <input
                                type="time"
                                name="day_start_time"
                                value="{{ $dayStartTime }}"
                                class="w-full rounded-lg border-gray-300 text-sm"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-1">Day End Time</label>
                            <input
                                type="time"
                                name="day_end_time"
                                value="{{ $dayEndTime }}"
                                class="w-full rounded-lg border-gray-300 text-sm"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-1">Duration per Group (minutes)</label>
                            <input
                                type="number"
                                name="duration_per_group"
                                min="1"
                                value="{{ $durationPerGroup }}"
                                class="w-full rounded-lg border-gray-300 text-sm"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-1">Max Members</label>
                            <input
                                type="number"
                                name="max_members_per_group"
                                min="1"
                                max="10"
                                value="{{ $maxMembersPerGroup }}"
                                class="w-full rounded-lg border-gray-300 text-sm"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-1">Adviser</label>
                            <select name="requires_technical_adviser" class="w-full rounded-lg border-gray-300 text-sm">
                                <option value="0" {{ $requiresTechnicalAdviser == '0' ? 'selected' : '' }}>Off</option>
                                <option value="1" {{ $requiresTechnicalAdviser == '1' ? 'selected' : '' }}>On</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-1">Registration</label>
                            <select name="registration_status" class="w-full rounded-lg border-gray-300 text-sm">
                                <option value="open" {{ $registrationStatus === 'open' ? 'selected' : '' }}>Open</option>
                                <option value="closed" {{ $registrationStatus === 'closed' ? 'selected' : '' }}>Closed</option>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium mb-1">Schedule Status</label>
                            <select name="schedule_status" class="w-full rounded-lg border-gray-300 text-sm">
                                <option value="draft" {{ $scheduleStatus === 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="finalized" {{ $scheduleStatus === 'finalized' ? 'selected' : '' }}>Finalized</option>
                                <option value="ongoing" {{ $scheduleStatus === 'ongoing' ? 'selected' : '' }}>Ongoing</option>
                                <option value="completed" {{ $scheduleStatus === 'completed' ? 'selected' : '' }}>Completed</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div>
                            <h3 class="text-base font-semibold">Rooms and Panelists</h3>
                            <p class="text-sm text-gray-500">Compact horizontal cards to keep the setup visible on screen.</p>
                        </div>

                        <button type="button" onclick="addRoomRow()" class="px-4 py-2 rounded-lg bg-gray-900 text-white hover:bg-gray-800 text-sm">
                            Add Room
                        </button>
                    </div>

                    <div id="rooms-wrapper" class="grid grid-cols-1 xl:grid-cols-2 gap-4"></div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-blue-600 text-white hover:bg-blue-700 text-sm font-medium">
                        {{ $isEditMode ? 'Update Presentation Setup' : 'Save Presentation Setup' }}
                    </button>
                </div>
            </form>
        </div>

        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow-sm border p-5">
                <h3 class="text-base font-semibold mb-3">Quick Notes</h3>
                <div class="space-y-2 text-sm text-gray-600">
                    <p>Use date range and daily time window for multi-day scheduling.</p>
                    <p>Existing and new panelists can be combined per room.</p>
                    <p>Registered groups are automatically added to the queue based on the next available slot.</p>
                </div>
            </div>

            @if($capacityData)
                <div class="bg-white rounded-xl shadow-sm border p-5">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div>
                            <h3 class="text-base font-semibold">Capacity Analysis</h3>
                            <p class="text-sm text-gray-500">
                                Based on {{ $editingSetup ? 'the selected setup' : 'the latest setup' }}.
                            </p>
                        </div>

                        @if($capacityData['is_insufficient'])
                            <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-700">
                                Insufficient
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700">
                                Enough
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-lg bg-gray-50 p-3">
                            <div class="text-gray-500">Days</div>
                            <div class="font-semibold text-gray-900">{{ $capacityData['days_count'] }}</div>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-3">
                            <div class="text-gray-500">Rooms</div>
                            <div class="font-semibold text-gray-900">{{ $capacityData['rooms_count'] }}</div>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-3">
                            <div class="text-gray-500">Minutes / Day</div>
                            <div class="font-semibold text-gray-900">{{ $capacityData['available_minutes_per_day'] }}</div>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-3">
                            <div class="text-gray-500">Duration / Group</div>
                            <div class="font-semibold text-gray-900">{{ $capacityData['duration_per_group'] }} mins</div>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-3">
                            <div class="text-gray-500">Slots / Room / Day</div>
                            <div class="font-semibold text-gray-900">{{ $capacityData['slots_per_room_per_day'] }}</div>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-3">
                            <div class="text-gray-500">Registered Groups</div>
                            <div class="font-semibold text-gray-900">{{ $capacityData['registered_groups_count'] }}</div>
                        </div>

                        <div class="rounded-lg bg-blue-50 p-3 border border-blue-100 col-span-2">
                            <div class="text-blue-600">Total Capacity</div>
                            <div class="font-semibold text-blue-900 text-lg">{{ $capacityData['total_capacity'] }}</div>
                        </div>
                    </div>

                    <div class="mt-4">
                        @if($capacityData['is_insufficient'])
                            <div class="rounded-lg border border-red-200 bg-red-50 p-3">
                                <p class="text-sm font-medium text-red-700">
                                    Not enough slots. Short by {{ abs($capacityData['remaining_slots']) }} group(s).
                                </p>

                                @if(!empty($capacityData['suggestions']))
                                    <div class="mt-2">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-red-600 mb-1">
                                            Suggestions
                                        </p>
                                        <ul class="list-disc pl-5 text-sm text-red-700 space-y-1">
                                            @foreach($capacityData['suggestions'] as $suggestion)
                                                <li>{{ $suggestion }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="rounded-lg border border-green-200 bg-green-50 p-3">
                                <p class="text-sm font-medium text-green-700">
                                    Enough capacity with {{ $capacityData['remaining_slots'] }} slot(s) remaining.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="bg-white rounded-xl shadow-sm border p-5">
                <h3 class="text-base font-semibold mb-3">Existing Setups</h3>

                <div class="space-y-3 max-h-[700px] overflow-y-auto pr-1">
                    @forelse($setups as $setup)
                        <div class="border rounded-lg p-3">
                            <div class="font-semibold text-sm">{{ $setup->category->name ?? 'No Category' }}</div>

                            <div class="text-xs text-gray-600 mt-1">
                                {{ optional($setup->start_date)->format('Y-m-d') }}
                                to
                                {{ optional($setup->end_date)->format('Y-m-d') }}
                                |
                                {{ $setup->day_start_time }} - {{ $setup->day_end_time }}
                            </div>

                            <div class="text-xs text-gray-500 mt-1">
                                Duration/Group: {{ $setup->duration_per_group }} mins
                            </div>

                            <div class="text-xs text-gray-500 mt-1">
                                Rooms: {{ $setup->rooms->count() }} |
                                Registration: {{ ucfirst($setup->registration_status) }}
                            </div>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <a href="{{ route('admin.presentation-setup.edit', $setup) }}"
                                   class="px-3 py-1.5 rounded-lg border text-xs hover:bg-gray-50">
                                    Edit
                                </a>

                                <form action="{{ route('admin.presentation-setup.destroy', $setup) }}"
                                      method="POST"
                                      onsubmit="return confirm('Delete this setup?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-lg border border-red-300 text-red-600 text-xs hover:bg-red-50">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No presentation setups yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<script id="old-rooms-data" type="application/json">
{!! json_encode($formData['rooms'] ?? []) !!}
</script>
@endsection

@push('scripts')
<script>
    let roomIndex = 0;

    const existingPanelistOptions = `
        @foreach($existingPanelists as $panelist)
            <option value="{{ $panelist->id }}">
                {{ $panelist->full_name }}{{ $panelist->access_code ? ' - ' . $panelist->access_code : '' }}
            </option>
        @endforeach
    `;

    const oldRooms = JSON.parse(
        document.getElementById('old-rooms-data').textContent || '[]'
    );

    function toggleCategoryFields() {
        const selected = document.querySelector('input[name="category_option"]:checked')?.value;
        const existingField = document.getElementById('existing-category-field');
        const newNameField = document.getElementById('new-category-name-field');
        const newDescriptionField = document.getElementById('new-category-description-field');

        if (selected === 'existing') {
            existingField.removeAttribute('disabled');
            newNameField.setAttribute('disabled', 'disabled');
            newDescriptionField.setAttribute('disabled', 'disabled');
        } else {
            existingField.setAttribute('disabled', 'disabled');
            newNameField.removeAttribute('disabled');
            newDescriptionField.removeAttribute('disabled');
        }
    }

    function randomAccessCode(length = 8) {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        let result = '';

        for (let i = 0; i < length; i++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }

        return result;
    }

    function generateSingleCode(button) {
        const container = button.closest('.flex');
        const input = container.querySelector('.access-code-input');

        if (input) {
            input.value = randomAccessCode();
        }
    }

    function removeRoom(button) {
        button.closest('.room-item').remove();
    }

    function removePanelist(button) {
        button.closest('.new-panelist-item').remove();
    }

    function addInlinePanelist(roomIdx, panelistData = {}) {
        const wrapper = document.getElementById(`new-panelists-wrapper-${roomIdx}`);
        if (!wrapper) return;

        const panelistIndex = wrapper.querySelectorAll('.new-panelist-item').length;

        const html = `
            <div class="new-panelist-item border rounded-lg p-3 bg-gray-50">
                <div class="flex items-center justify-between mb-3">
                    <h5 class="text-xs font-semibold uppercase tracking-wide text-gray-600">New Panelist</h5>
                    <button type="button" onclick="removePanelist(this)" class="text-xs text-red-600 hover:text-red-800">
                        Remove
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium mb-1">Full Name</label>
                        <input
                            type="text"
                            name="rooms[${roomIdx}][new_panelists][${panelistIndex}][full_name]"
                            value="${panelistData.full_name ?? ''}"
                            class="w-full rounded-lg border-gray-300 text-sm"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Email</label>
                        <input
                            type="email"
                            name="rooms[${roomIdx}][new_panelists][${panelistIndex}][email]"
                            value="${panelistData.email ?? ''}"
                            class="w-full rounded-lg border-gray-300 text-sm"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Status</label>
                        <select name="rooms[${roomIdx}][new_panelists][${panelistIndex}][status]" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="active" ${(panelistData.status ?? 'active') === 'active' ? 'selected' : ''}>Active</option>
                            <option value="inactive" ${(panelistData.status ?? '') === 'inactive' ? 'selected' : ''}>Inactive</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium mb-1">Access Code</label>
                        <div class="flex gap-2">
                            <input
                                type="text"
                                name="rooms[${roomIdx}][new_panelists][${panelistIndex}][access_code]"
                                value="${panelistData.access_code ?? ''}"
                                class="w-full rounded-lg border-gray-300 text-sm access-code-input"
                            >
                            <button type="button" onclick="generateSingleCode(this)" class="px-3 py-2 rounded-lg bg-gray-900 text-white text-xs">
                                Generate
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        wrapper.insertAdjacentHTML('beforeend', html);
    }

    function addRoomRow(roomData = {}) {
        const wrapper = document.getElementById('rooms-wrapper');
        if (!wrapper) return;

        const currentIndex = roomIndex;
        const selectedExistingPanelists = roomData.existing_panelist_ids ?? [];

        const html = `
            <div class="room-item border rounded-xl p-4 bg-white">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-gray-900 text-white text-xs font-semibold">
                            ${currentIndex + 1}
                        </span>
                        <h4 class="text-sm font-semibold">Room Setup</h4>
                    </div>

                    <button type="button" onclick="removeRoom(this)" class="text-xs text-red-600 hover:text-red-800">
                        Remove
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Room Name</label>
                        <input
                            type="text"
                            name="rooms[${currentIndex}][room_name]"
                            value="${roomData.room_name ?? ''}"
                            class="w-full rounded-lg border-gray-300 text-sm"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Order</label>
                        <input
                            type="number"
                            name="rooms[${currentIndex}][display_order]"
                            value="${roomData.display_order ?? (currentIndex + 1)}"
                            class="w-full rounded-lg border-gray-300 text-sm"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Status</label>
                        <select name="rooms[${currentIndex}][room_status]" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="not_started" ${(roomData.room_status ?? 'not_started') === 'not_started' ? 'selected' : ''}>Not Started</option>
                            <option value="ongoing" ${(roomData.room_status ?? '') === 'ongoing' ? 'selected' : ''}>Ongoing</option>
                            <option value="delayed" ${(roomData.room_status ?? '') === 'delayed' ? 'selected' : ''}>Delayed</option>
                            <option value="finished" ${(roomData.room_status ?? '') === 'finished' ? 'selected' : ''}>Finished</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Existing Panelists</label>
                        <input type="hidden" name="rooms[${currentIndex}][existing_panelist_ids][]" value="">
                        <select name="rooms[${currentIndex}][existing_panelist_ids][]" multiple class="w-full rounded-lg border-gray-300 h-32 text-sm existing-panelists-select">
                            ${existingPanelistOptions}
                        </select>
                        <p class="text-[11px] text-gray-500 mt-1">Ctrl/Cmd for multiple selection.</p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-medium">New Panelists</label>
                            <button type="button" onclick="addInlinePanelist(${currentIndex})" class="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-xs">
                                Add
                            </button>
                        </div>

                        <div id="new-panelists-wrapper-${currentIndex}" class="space-y-3 max-h-72 overflow-y-auto pr-1"></div>
                    </div>
                </div>
            </div>
        `;

        wrapper.insertAdjacentHTML('beforeend', html);

        const roomElement = wrapper.lastElementChild;
        const select = roomElement.querySelector('.existing-panelists-select');

        Array.from(select.options).forEach(option => {
            option.selected = selectedExistingPanelists.map(String).includes(option.value);
        });

        if (roomData.new_panelists && roomData.new_panelists.length) {
            roomData.new_panelists.forEach(panelist => addInlinePanelist(currentIndex, panelist));
        } else {
            addInlinePanelist(currentIndex);
        }

        roomIndex++;
    }

    document.addEventListener('DOMContentLoaded', function () {
        toggleCategoryFields();

        if (oldRooms.length > 0) {
            oldRooms.forEach(room => addRoomRow(room));
        } else {
            addRoomRow();
        }
    });
</script>
@endpush