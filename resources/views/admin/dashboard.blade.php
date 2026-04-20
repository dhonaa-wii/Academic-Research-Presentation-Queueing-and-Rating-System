@extends('layouts.admin')

@section('page-title', 'Dashboard')
@section('page-description', 'Overview of the research presentation queueing system.')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <p class="text-sm text-gray-500">Total Categories</p>
            <h3 class="text-3xl font-bold mt-2 text-gray-900">{{ $stats['total_categories'] }}</h3>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <p class="text-sm text-gray-500">Presentation Setups</p>
            <h3 class="text-3xl font-bold mt-2 text-gray-900">{{ $stats['total_setups'] }}</h3>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <p class="text-sm text-gray-500">Open Registrations</p>
            <h3 class="text-3xl font-bold mt-2 text-gray-900">{{ $stats['open_registrations'] }}</h3>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <p class="text-sm text-gray-500">Total Research Groups</p>
            <h3 class="text-3xl font-bold mt-2 text-gray-900">{{ $stats['total_groups'] }}</h3>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <p class="text-sm text-gray-500">Active Rooms</p>
            <h3 class="text-3xl font-bold mt-2 text-gray-900">{{ $stats['total_rooms'] }}</h3>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <p class="text-sm text-gray-500">Ongoing Presentations</p>
            <h3 class="text-3xl font-bold mt-2 text-gray-900">{{ $stats['ongoing_presentations'] }}</h3>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <p class="text-sm text-gray-500">Completed Presentations</p>
            <h3 class="text-3xl font-bold mt-2 text-gray-900">{{ $stats['completed_presentations'] }}</h3>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <div class="flex items-start justify-between gap-4 mb-5">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Current Activity Overview</h3>
                    <p class="text-sm text-gray-500">Current setup and live presentation summary.</p>
                </div>
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium border border-blue-200 bg-blue-50 text-blue-700">
                    Registration: {{ $currentActivity['registration_status'] }}
                </span>
            </div>

            <div class="mb-5 rounded-2xl bg-gray-50 border border-gray-200 p-4">
                <div class="text-sm text-gray-500">Current Category / Setup</div>
                <div class="mt-1 text-xl font-semibold text-gray-900">
                    {{ $currentActivity['category_name'] }}
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-xs uppercase tracking-wide text-gray-500">Rooms in Use</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">{{ $currentActivity['rooms_in_use'] }}</div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-xs uppercase tracking-wide text-gray-500">Queued</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">{{ $currentActivity['queued_groups'] }}</div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-xs uppercase tracking-wide text-gray-500">Completed</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">{{ $currentActivity['completed_groups'] }}</div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-xs uppercase tracking-wide text-gray-500">Delayed</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">{{ $currentActivity['delayed_groups'] }}</div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="text-xs uppercase tracking-wide text-gray-500">No Show</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">{{ $currentActivity['no_show_groups'] }}</div>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Quick Actions</h3>
            <p class="text-sm text-gray-500 mb-5">Jump to the most used admin modules.</p>

            <div class="space-y-3">
                <a href="{{ route('admin.presentation-setup.index') }}"
                   class="flex items-center justify-between rounded-xl border border-gray-200 px-4 py-3 hover:bg-gray-50">
                    <span class="text-sm font-medium text-gray-700">Presentation Setup</span>
                    <span class="text-xs text-gray-400">Open</span>
                </a>

                <a href="{{ route('admin.monitoring.index') }}"
                   class="flex items-center justify-between rounded-xl border border-gray-200 px-4 py-3 hover:bg-gray-50">
                    <span class="text-sm font-medium text-gray-700">Monitoring</span>
                    <span class="text-xs text-gray-400">Open</span>
                </a>

                <a href="{{ route('admin.reports.index') }}"
                   class="flex items-center justify-between rounded-xl border border-gray-200 px-4 py-3 hover:bg-gray-50">
                    <span class="text-sm font-medium text-gray-700">Reports</span>
                    <span class="text-xs text-gray-400">Open</span>
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Registered Groups per Category</h3>
            <div class="h-80">
                <canvas id="groupsPerCategoryChart"></canvas>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Presentation Status Breakdown</h3>
            <div class="h-80">
                <canvas id="statusBreakdownChart"></canvas>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Room Utilization Overview</h3>
            <div class="h-80">
                <canvas id="roomUtilizationChart"></canvas>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Queue Progress Summary</h3>
            <div class="h-80">
                <canvas id="queueProgressChart"></canvas>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <div class="flex items-center justify-between gap-4 mb-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Quick Monitoring Snapshot</h3>
                    <p class="text-sm text-gray-500">Compact room-level overview.</p>
                </div>
            </div>

            <div class="space-y-4">
                @forelse($roomSnapshots as $room)
                    <div class="rounded-2xl border border-gray-200 p-4">
                        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                            <div>
                                <div class="text-sm font-semibold text-gray-900">{{ $room['room_name'] }}</div>
                                <div class="mt-1 text-xs text-gray-500">
                                    Status: {{ ucfirst(str_replace('_', ' ', $room['room_status'])) }}
                                </div>
                            </div>

                            <div class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">
                                Remaining: {{ $room['remaining_groups'] }}
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="rounded-xl bg-gray-50 p-3 border border-gray-200">
                                <div class="text-xs uppercase tracking-wide text-gray-500">Current Presenter</div>
                                <div class="mt-1 text-sm font-medium text-gray-900">{{ $room['current_presenter'] }}</div>
                            </div>

                            <div class="rounded-xl bg-gray-50 p-3 border border-gray-200">
                                <div class="text-xs uppercase tracking-wide text-gray-500">Next Presenter</div>
                                <div class="mt-1 text-sm font-medium text-gray-900">{{ $room['next_presenter'] }}</div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500">
                        No room snapshot available yet.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Recent Activity</h3>
            <p class="text-sm text-gray-500 mb-4">Latest queue and presentation updates.</p>

            <div class="space-y-4">
                @forelse($recentActivities as $activity)
                    <div class="border-l-2 border-gray-200 pl-4">
                        <div class="text-sm font-semibold text-gray-900">{{ $activity['title'] }}</div>
                        <div class="mt-1 text-sm text-gray-600">{{ $activity['message'] }}</div>
                        <div class="mt-1 text-xs text-gray-400">
                            {{ $activity['room'] }} • {{ $activity['time'] }}
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500">
                        No recent activity yet.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const chartData = @json($chartData);

    function makeBarChart(canvasId, labels, values, label) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return;

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: values,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }

    function makeDoughnutChart(canvasId, labels, values) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return;

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }

    makeBarChart(
        'groupsPerCategoryChart',
        chartData.groups_per_category.map(item => item.label),
        chartData.groups_per_category.map(item => item.value),
        'Registered Groups'
    );

    makeDoughnutChart(
        'statusBreakdownChart',
        chartData.status_breakdown.map(item => item.label),
        chartData.status_breakdown.map(item => item.value)
    );

    makeBarChart(
        'roomUtilizationChart',
        chartData.room_utilization.map(item => item.label),
        chartData.room_utilization.map(item => item.value),
        'Assigned Groups'
    );

    makeBarChart(
        'queueProgressChart',
        chartData.queue_progress.map(item => item.label),
        chartData.queue_progress.map(item => item.value),
        'Queue Summary'
    );
</script>
@endpush