@extends('layouts.admin')

@section('title', 'Monitoring')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Monitoring & Live Control</h1>
            <p class="text-sm text-slate-500">
                Single-page room monitoring with live queue adjustment.
            </p>
        </div>

        <form method="GET" action="{{ route('admin.monitoring.index') }}" class="w-full lg:w-auto">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                <div class="w-full sm:min-w-[320px]">
                    <label for="setup_id" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Presentation Setup
                    </label>
                    <select
                        name="setup_id"
                        id="setup_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                        onchange="this.form.submit()"
                    >
                        <option value="">Select setup</option>
                        @foreach ($presentationSetups as $setup)
                            <option value="{{ $setup->id }}" @selected(optional($selectedSetup)->id === $setup->id)>
                                {{ $setup->category->name ?? 'No Category' }}
                                —
                                {{ $setup->start_date ? \Carbon\Carbon::parse($setup->start_date)->format('M d, Y') : 'No Start Date' }}
                                @if ($setup->end_date)
                                    to {{ \Carbon\Carbon::parse($setup->end_date)->format('M d, Y') }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($selectedRoom)
                    <input type="hidden" name="room_id" value="{{ $selectedRoom->id }}">
                @endif
            </div>
        </form>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if (!$selectedSetup)
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">
            Select a presentation setup to start monitoring.
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="space-y-4 xl:col-span-7">
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="mb-4 flex flex-wrap gap-2">
                        @forelse ($rooms as $room)
                            <a
                                href="{{ route('admin.monitoring.index', ['setup_id' => $selectedSetup->id, 'room_id' => $room->id]) }}"
                                class="rounded-lg px-4 py-2 text-sm font-medium transition
                                    {{ optional($selectedRoom)->id === $room->id
                                        ? 'bg-indigo-600 text-white'
                                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                            >
                                {{ $room->room_name }}
                            </a>
                        @empty
                            <span class="text-sm text-slate-500">No rooms available.</span>
                        @endforelse
                    </div>

                    @if ($selectedRoom)
                        <div class="mb-3 flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-bold text-slate-800">{{ $selectedRoom->room_name }}</h2>
                                <p class="text-sm text-slate-500">Queue list only</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="border-b border-slate-200 text-left text-slate-500">
                                        <th class="px-3 py-3 font-semibold">Queue</th>
                                        <th class="px-3 py-3 font-semibold">Leader</th>
                                        <th class="px-3 py-3 font-semibold">Project Title</th>
                                        <th class="px-3 py-3 font-semibold">Planned Time</th>
                                        <th class="px-3 py-3 font-semibold">Adjusted Time</th>
                                        <th class="px-3 py-3 font-semibold">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($queueGroups as $group)
                                        @php
                                            $groupStatusClass = match($group->presentation_status) {
                                                'queued' => 'bg-slate-100 text-slate-700',
                                                'ongoing' => 'bg-blue-100 text-blue-700',
                                                'completed' => 'bg-emerald-100 text-emerald-700',
                                                'no_show' => 'bg-amber-100 text-amber-700',
                                                'delayed' => 'bg-rose-100 text-rose-700',
                                                default => 'bg-slate-100 text-slate-700',
                                            };
                                        @endphp

                                        <tr class="border-b border-slate-100">
                                            <td class="px-3 py-3 font-semibold text-slate-700">
                                                {{ $group->queue_number ?? '—' }}
                                            </td>

                                            <td class="px-3 py-3 text-slate-700">
                                                {{ $group->leader?->member_name ?? 'No leader' }}
                                            </td>

                                            <td class="px-3 py-3 text-slate-600">
                                                <div class="max-w-[280px] truncate" title="{{ $group->project_title }}">
                                                    {{ $group->project_title }}
                                                </div>
                                            </td>

                                            <td class="px-3 py-3 text-slate-600">
                                                @if ($group->scheduled_datetime)
                                                    @php
                                                        $scheduledDate = \Carbon\Carbon::parse($group->scheduled_datetime);
                                                        $isTodaySchedule = $scheduledDate->toDateString() === $today;
                                                    @endphp

                                                    <div>{{ $scheduledDate->format('M d, Y h:i A') }}</div>
                                                    <div class="mt-1">
                                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $isTodaySchedule ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                                            {{ $isTodaySchedule ? 'Today' : 'Upcoming' }}
                                                        </span>
                                                    </div>
                                                @else
                                                    —
                                                @endif
                                            </td>

                                            <td class="px-3 py-3 text-slate-600">
                                                {{ $group->adjusted_datetime ? \Carbon\Carbon::parse($group->adjusted_datetime)->format('M d, Y h:i A') : '—' }}
                                            </td>

                                            <td class="px-3 py-3">
                                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $groupStatusClass }}">
                                                    {{ str_replace('_', ' ', $group->presentation_status) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-3 py-8 text-center text-slate-500">
                                                No groups assigned to this room yet.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="xl:col-span-5">
                @if ($selectedRoom)
                    @php
                        $roomStatusClass = match($selectedRoom->room_status) {
                            'not_started' => 'bg-slate-100 text-slate-700',
                            'waiting' => 'bg-amber-100 text-amber-700',
                            'ongoing' => 'bg-blue-100 text-blue-700',
                            'delayed' => 'bg-rose-100 text-rose-700',
                            'day_closed' => 'bg-orange-100 text-orange-700',
                            'finished' => 'bg-emerald-100 text-emerald-700',
                            default => 'bg-slate-100 text-slate-700',
                        };

                        $delayedGroup = $queueGroups->firstWhere('presentation_status', 'delayed');

                        $hasRemainingGroups = $queueGroups->contains(function ($group) {
                            return in_array($group->presentation_status, ['queued', 'no_show', 'delayed'], true);
                        });
                    @endphp

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-5 flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-xl font-bold text-slate-800">{{ $selectedRoom->room_name }}</h2>
                                <p class="text-sm text-slate-500">
                                    {{ $selectedSetup->category->name ?? 'No Category' }}
                                </p>
                            </div>

                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $roomStatusClass }}">
                                {{ str_replace('_', ' ', $selectedRoom->room_status) }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="rounded-lg bg-slate-50 p-3">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Actual Room Start</p>
                                <p class="mt-1 text-sm text-slate-700">
                                    {{ $selectedRoom->actual_start_time ? \Carbon\Carbon::parse($selectedRoom->actual_start_time)->format('M d, Y h:i A') : 'Not started yet' }}
                                </p>
                            </div>

                            <div class="rounded-lg bg-slate-50 p-3">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Duration Per Group</p>
                                <p class="mt-1 text-sm text-slate-700">
                                    {{ $selectedSetup->duration_per_group ?? 0 }} minute(s)
                                </p>
                            </div>
                        </div>

                        <div class="mt-5 space-y-4">
                            <div class="rounded-lg border border-slate-200 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Current Active Group</p>

                                @if ($currentGroup)
                                    <div class="mt-2 space-y-1">
                                        <p class="font-semibold text-slate-800">{{ $currentGroup->leader?->member_name ?? 'No leader' }}</p>
                                        <p class="text-sm text-slate-600">{{ $currentGroup->project_title }}</p>
                                        <p class="text-xs text-slate-500">
                                            Started:
                                            {{ $currentGroup->actual_start_time ? \Carbon\Carbon::parse($currentGroup->actual_start_time)->format('M d, Y h:i A') : '—' }}
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            Adjusted:
                                            {{ $currentGroup->adjusted_datetime ? \Carbon\Carbon::parse($currentGroup->adjusted_datetime)->format('M d, Y h:i A') : '—' }}
                                        </p>
                                    </div>
                                @else
                                    <p class="mt-2 text-sm text-slate-500">No active presentation.</p>
                                @endif
                            </div>

                            <div class="rounded-lg border border-slate-200 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Recommended Next (Today)</p>

                                @if ($recommendedGroup)
                                    <div class="mt-2 space-y-1">
                                        <p class="font-semibold text-slate-800">{{ $recommendedGroup->leader?->member_name ?? 'No leader' }}</p>
                                        <p class="text-sm text-slate-600">{{ $recommendedGroup->project_title }}</p>
                                        <p class="text-xs text-slate-500">
                                            Planned:
                                            {{ $recommendedGroup->scheduled_datetime ? \Carbon\Carbon::parse($recommendedGroup->scheduled_datetime)->format('M d, Y h:i A') : '—' }}
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            Adjusted:
                                            {{ $recommendedGroup->adjusted_datetime ? \Carbon\Carbon::parse($recommendedGroup->adjusted_datetime)->format('M d, Y h:i A') : '—' }}
                                        </p>
                                    </div>
                                @else
                                    <p class="mt-2 text-sm text-slate-500">No more scheduled groups for today.</p>
                                @endif
                            </div>

                            <div class="rounded-lg border border-slate-200 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Continue Queue</p>

                                @if ($continueGroup)
                                    <div class="mt-2 space-y-1">
                                        <p class="font-semibold text-slate-800">{{ $continueGroup->leader?->member_name ?? 'No leader' }}</p>
                                        <p class="text-sm text-slate-600">{{ $continueGroup->project_title }}</p>
                                        <p class="text-xs text-slate-500">
                                            Planned:
                                            {{ $continueGroup->scheduled_datetime ? \Carbon\Carbon::parse($continueGroup->scheduled_datetime)->format('M d, Y h:i A') : '—' }}
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            Adjusted:
                                            {{ $continueGroup->adjusted_datetime ? \Carbon\Carbon::parse($continueGroup->adjusted_datetime)->format('M d, Y h:i A') : '—' }}
                                        </p>
                                    </div>
                                @else
                                    <p class="mt-2 text-sm text-slate-500">No remaining queued group.</p>
                                @endif
                            </div>

                            <div class="rounded-lg border border-slate-200 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Next Preview After Call</p>

                                @if ($nextGroup)
                                    <div class="mt-2 space-y-1">
                                        <p class="font-semibold text-slate-800">{{ $nextGroup->leader?->member_name ?? 'No leader' }}</p>
                                        <p class="text-sm text-slate-600">{{ $nextGroup->project_title }}</p>
                                        <p class="text-xs text-slate-500">
                                            Adjusted:
                                            {{ $nextGroup->adjusted_datetime ? \Carbon\Carbon::parse($nextGroup->adjusted_datetime)->format('M d, Y h:i A') : '—' }}
                                        </p>
                                    </div>
                                @else
                                    <p class="mt-2 text-sm text-slate-500">No next preview available.</p>
                                @endif
                            </div>
                        </div>

                        <div class="mt-6 border-t border-slate-200 pt-5">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Live Actions
                            </p>

                            <div class="flex flex-wrap gap-2">
                                @if (in_array($selectedRoom->room_status, ['not_started', 'day_closed'], true))
                                    <form method="POST" action="{{ route('admin.monitoring.rooms.start', $selectedRoom) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                            Start Room
                                        </button>
                                    </form>
                                @endif

                                @if (in_array($selectedRoom->room_status, ['waiting', 'ongoing', 'delayed'], true) && !$currentGroup)
                                    @if ($recommendedGroup)
                                        <form method="POST" action="{{ route('admin.monitoring.live.start-presentation', $recommendedGroup) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                                Start Recommended Group
                                            </button>
                                        </form>

                                        @if ($recommendedGroup->presentation_status !== 'ongoing')
                                            <form method="POST" action="{{ route('admin.monitoring.live.mark-no-show', $recommendedGroup) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-600">
                                                    Mark Recommended No Show
                                                </button>
                                            </form>
                                        @endif
                                    @elseif ($continueGroup)
                                        <form method="POST" action="{{ route('admin.monitoring.live.start-presentation', $continueGroup) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                                Continue Next Group
                                            </button>
                                        </form>

                                        @if ($continueGroup->presentation_status !== 'ongoing')
                                            <form method="POST" action="{{ route('admin.monitoring.live.mark-no-show', $continueGroup) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-600">
                                                    Mark Continue No Show
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                @endif

                                @if ($currentGroup && $selectedRoom->room_status === 'ongoing')
                                    <form method="POST" action="{{ route('admin.monitoring.live.mark-delayed', $currentGroup) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-rose-500 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-600">
                                            Mark Delayed
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.monitoring.live.complete-presentation', $currentGroup) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                                            Complete Presentation
                                        </button>
                                    </form>
                                @endif

                                @if ($selectedRoom->room_status === 'delayed' && $delayedGroup)
                                    <form method="POST" action="{{ route('admin.monitoring.live.resume-presentation', $delayedGroup) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700">
                                            Resume Presentation
                                        </button>
                                    </form>
                                @endif

                                @if (!$currentGroup && in_array($selectedRoom->room_status, ['waiting', 'day_closed', 'delayed'], true))
                                    <form method="POST" action="{{ route('admin.monitoring.rooms.finish-day', $selectedRoom) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">
                                            Finish Day
                                        </button>
                                    </form>
                                @endif

                                @if (!$currentGroup && !$hasRemainingGroups && $selectedRoom->room_status !== 'finished')
                                    <form method="POST" action="{{ route('admin.monitoring.rooms.finish', $selectedRoom) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-slate-700 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                                            Finish Room
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="mt-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                                Planned time stays as the original generated schedule. Adjusted time updates after every live control action.
                            </div>
                        </div>
                    </div>
                @else
                    <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-500">
                        No room selected.
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection