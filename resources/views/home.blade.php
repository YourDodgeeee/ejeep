@extends('layouts.app')

@section('page-title', 'Dashboard')
@section('page-subtitle', 'System overview')

@section('content')
<div class="row g-3">
    <div class="col-xl-3 col-sm-6">
        <div class="card shadow-sm border-start border-primary border-4 h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-3 me-3">
                        <i class="ph-users-three fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted fs-sm">Total Users</div>
                        <h3 class="mb-0">{{ number_format($totalUsers) }}</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="card shadow-sm border-start border-success border-4 h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle p-3 me-3">
                        <i class="ph-graduation-cap fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted fs-sm">Student Accounts</div>
                        <h3 class="mb-0">{{ number_format($totalStudents) }}</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="card shadow-sm border-start border-info border-4 h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle p-3 me-3">
                        <i class="ph-bus fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted fs-sm">Registered Jeeps</div>
                        <h3 class="mb-0">{{ number_format($totalJeeps) }}</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="card shadow-sm border-start border-warning border-4 h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle p-3 me-3">
                        <i class="ph-clock-countdown fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted fs-sm">Rides Recorded Today</div>
                        <h3 class="mb-0">{{ number_format($ridesToday) }}</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mt-0">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0">Recent Activities</h5>
                <span class="text-muted fs-sm">
                    {{ number_format($ridesToday) }} {{ \Illuminate\Support\Str::plural('ride', $ridesToday) }} today
                </span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Student</th>
                            <th>Jeep</th>
                            <th>Time In</th>
                            <th class="text-end">Recorded</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentActivities as $activity)
                            @php($timeIn = $activity->time_in ? \Illuminate\Support\Carbon::parse($activity->time_in) : null)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $activity->student->fullname ?? $activity->student_number }}</div>
                                    <div class="text-muted fs-sm">{{ $activity->student?->student_number ?? 'N/A' }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $activity->jeep->name ?? 'Unassigned' }}</div>
                                    <div class="text-muted fs-sm">{{ $activity->jeep_number ?? 'N/A' }}</div>
                                </td>
                                <td>
                                    <div>{{ $timeIn ? $timeIn->format('M d, Y g:i A') : '—' }}</div>
                                    @if (!is_null($activity->latitude) && !is_null($activity->longitude))
                                        <div class="text-muted fs-sm">Lat: {{ number_format($activity->latitude, 4) }}, Lng: {{ number_format($activity->longitude, 4) }}</div>
                                    @endif
                                </td>
                                <td class="text-end text-muted fs-sm">
                                    {{ optional($activity->created_at)->diffForHumans() ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    No ride activity has been recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100 mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0">Latest Announcements</h5>
                <span class="badge bg-primary bg-opacity-10 text-primary">{{ number_format($publishedAnnouncements) }} published</span>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($latestAnnouncements as $announcement)
                    <div class="list-group-item">
                        <div class="d-flex align-items-start">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center mb-1">
                                    <h6 class="mb-0 me-2">{{ $announcement->title }}</h6>
                                    <span class="badge {{ $announcement->status === 'Publish' ? 'bg-success' : 'bg-secondary' }}">{{ $announcement->status }}</span>
                                </div>
                                @if ($announcement->description)
                                    <p class="mb-1 text-muted">{{ \Illuminate\Support\Str::limit($announcement->description, 90) }}</p>
                                @endif
                                <div class="text-muted fs-sm">
                                    Posted {{ optional($announcement->created_at)->diffForHumans() ?? '—' }}
                                    @if ($announcement->user)
                                        · by {{ $announcement->user->fullname }}
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-center text-muted py-4">
                        No announcements have been posted yet.
                    </div>
                @endforelse
            </div>
        </div>
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0">Newest Users</h5>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($latestUsers as $user)
                    @php($initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->fullname ?? $user->email, 0, 1)))
                    <div class="list-group-item d-flex align-items-center">
                        <div class="rounded-circle bg-secondary bg-opacity-10 text-secondary d-flex align-items-center justify-content-center me-3" style="width: 42px; height: 42px;">
                            <span class="fw-semibold">{{ $initial }}</span>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center">
                                <h6 class="mb-0">{{ $user->fullname }}</h6>
                                @if ($user->role)
                                    <span class="badge bg-primary bg-opacity-10 text-primary ms-2">{{ $user->role }}</span>
                                @endif
                            </div>
                            <div class="text-muted fs-sm">{{ $user->email }}</div>
                        </div>
                        <div class="text-muted fs-sm text-nowrap ms-3">
                            {{ optional($user->created_at)->diffForHumans() ?? '—' }}
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-center text-muted py-4">
                        No users found.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
