@extends('layouts.admin')

@section('page-title', 'Reports')
@section('page-description', 'View presentation summaries, room utilization, and queue status reports.')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl shadow-sm border p-5">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="grid grid-cols-1 lg:grid-cols-4 gap-4 items-end">
            <div class="lg:col-span-2">
                <label class="block text-sm font-medium mb-1">Presentation Setup</label>
                <select name="setup_id" class="w-full rounded-lg border-gray-300 text-sm" onchange="this.form.submit()">
                    <option value="">Select setup</option>
                    @foreach($setups as $setup)
                        <option value="{{ $setup->id }}" {{ request('setup_id') == $setup->id ? 'selected' : '' }}>
                            {{ $setup->category->name ?? 'No Category' }} |
                            {{ optional($setup->start_date)->format('Y-m-d') ?? 'No Start Date' }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if($selectedSetup)
                <div>
                    <label class="block text-sm font-medium mb-1">Category</label>
                    <div class="px-3 py-2 rounded-lg bg-gray-50 border text-sm">
                        {{ $selectedSetup->category->name ?? 'No Category' }}
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Date Range</label>
                    <div class="px-3 py-2 rounded-lg bg-gray-50 border text-sm">
                        {{ optional($selectedSetup->start_date)->format('Y-m-d') ?? '—' }}
                        to
                        {{ optional($selectedSetup->end_date)->format('Y-m-d') ?? '—' }}
                    </div>
                </div>
            @endif
        </form>
    </div>

    @if(!$selectedSetup)
        <div class="bg-white rounded-xl shadow-sm border p-8 text-center text-gray-500">
            Select a presentation setup first to view reports.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl shadow-sm border p-5">
                <div class="text-sm text-gray-500 mb-1">Total Rooms</div>
                <div class="text-2xl font-bold">{{ $summary['total_rooms'] }}</div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border p-5">
                <div class="text-sm text-gray-500 mb-1">Total Groups</div>
                <div class="text-2xl font-bold">{{ $summary['total_groups'] }}</div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border p-5">
                <div class="text-sm text-gray-500 mb-1">Completed Groups</div>
                <div class="text-2xl font-bold">{{ $summary['completed_groups'] }}</div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border p-5">
                <div class="text-sm text-gray-500 mb-1">Ongoing Groups</div>
                <div class="text-2xl font-bold">{{ $summary['ongoing_groups'] }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl shadow-sm border p-5">
                <div class="text-sm text-gray-500 mb-1">Waiting Groups</div>
                <div class="text-2xl font-bold">{{ $summary['waiting_groups'] }}</div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border p-5">
                <div class="text-sm text-gray-500 mb-1">Absent Groups</div>
                <div class="text-2xl font-bold">{{ $summary['absent_groups'] }}</div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border p-5">
                <div class="text-sm text-gray-500 mb-1">Available Rooms</div>
                <div class="text-2xl font-bold">{{ $summary['available_rooms'] }}</div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border p-5">
                <div class="text-sm text-gray-500 mb-1">Finished Rooms</div>
                <div class="text-2xl font-bold">{{ $summary['finished_rooms'] }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl shadow-sm border p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-semibold">Room Status Summary</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b bg-gray-50">
                                <th class="text-left px-3 py-2 font-semibold">Room</th>
                                <th class="text-left px-3 py-2 font-semibold">Order</th>
                                <th class="text-left px-3 py-2 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rooms as $room)
                                <tr class="border-b">
                                    <td class="px-3 py-3 font-medium">{{ $room->room_name }}</td>
                                    <td class="px-3 py-3">{{ $room->display_order }}</td>
                                    <td class="px-3 py-3">
                                        <span class="inline-flex px-2 py-1 rounded-full text-xs border">
                                            {{ ucfirst(str_replace('_', ' ', $room->room_status)) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-3 py-4 text-gray-500">No rooms found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-semibold">Queue / Presentation Summary</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b bg-gray-50">
                                <th class="text-left px-3 py-2 font-semibold">Queue</th>
                                <th class="text-left px-3 py-2 font-semibold">Leader</th>
                                <th class="text-left px-3 py-2 font-semibold">Room</th>
                                <th class="text-left px-3 py-2 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($groups as $group)
                                <tr class="border-b">
                                    <td class="px-3 py-3 font-semibold">{{ $group->queue_number ?? '—' }}</td>
                                    <td class="px-3 py-3">
                                        {{ optional($group->leader)->member_name ?? $group->project_title ?? 'Unnamed Group' }}
                                    </td>
                                    <td class="px-3 py-3">
                                        {{ optional($group->room)->room_name ?? 'Not Assigned' }}
                                    </td>
                                    <td class="px-3 py-3">
                                        <span class="inline-flex px-2 py-1 rounded-full text-xs border">
                                            {{ ucfirst(str_replace('_', ' ', $group->presentation_status)) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-4 text-gray-500">No research groups found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl shadow-sm border p-5">
                <h3 class="text-base font-semibold mb-4">Group Status Breakdown</h3>

                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between border rounded-lg px-4 py-3">
                        <span>Waiting</span>
                        <span class="font-semibold">{{ $summary['waiting_groups'] }}</span>
                    </div>
                    <div class="flex items-center justify-between border rounded-lg px-4 py-3">
                        <span>Ongoing</span>
                        <span class="font-semibold">{{ $summary['ongoing_groups'] }}</span>
                    </div>
                    <div class="flex items-center justify-between border rounded-lg px-4 py-3">
                        <span>Completed</span>
                        <span class="font-semibold">{{ $summary['completed_groups'] }}</span>
                    </div>
                    <div class="flex items-center justify-between border rounded-lg px-4 py-3">
                        <span>Absent</span>
                        <span class="font-semibold">{{ $summary['absent_groups'] }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border p-5">
                <h3 class="text-base font-semibold mb-4">Room Status Breakdown</h3>

                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between border rounded-lg px-4 py-3">
                        <span>Available</span>
                        <span class="font-semibold">{{ $summary['available_rooms'] }}</span>
                    </div>
                    <div class="flex items-center justify-between border rounded-lg px-4 py-3">
                        <span>Ongoing</span>
                        <span class="font-semibold">{{ $summary['ongoing_rooms'] }}</span>
                    </div>
                    <div class="flex items-center justify-between border rounded-lg px-4 py-3">
                        <span>Delayed</span>
                        <span class="font-semibold">{{ $summary['delayed_rooms'] }}</span>
                    </div>
                    <div class="flex items-center justify-between border rounded-lg px-4 py-3">
                        <span>Finished</span>
                        <span class="font-semibold">{{ $summary['finished_rooms'] }}</span>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection