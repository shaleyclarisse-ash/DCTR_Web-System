@php
    $activeBatch = old('_batch', session('active_batch', $batches->first()?->id));
    $availableRooms = $rooms->where('status', 'available');
@endphp
<details class="panel batch-create" @if($batches->isEmpty() || array_key_exists('code', old())) open @endif>
    <summary>
        <i class="bi bi-plus-circle" aria-hidden="true"></i> Create a TDC batch
        <i class="bi bi-chevron-down batch-toggle ms-auto" aria-hidden="true"></i>
    </summary>
    <form method="post" action="{{ route('driving-records.batch') }}">
        @csrf
        <label>Batch code
            <input class="form-control" name="code" maxlength="100" placeholder="e.g. TDC-2026-001" value="{{ old('code') }}" required>
        </label>
        <label>Course
            <select class="form-select" name="course_id" required>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" @selected(old('course_id') == $course->id)>{{ $course->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Instructor
            <select class="form-select" name="instructor_id" required>
                <option value="">Select instructor</option>
                @foreach($instructors as $instructor)
                    <option value="{{ $instructor->id }}" @selected(old('instructor_id') == $instructor->id)>{{ $instructor->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Seat capacity
            <input class="form-control" type="number" name="capacity" min="1" max="65535" placeholder="e.g. 10" value="{{ old('_batch') ? '' : old('capacity') }}" required>
        </label>
        <button class="btn btn-accent">Create batch</button>
    </form>
</details>

<section class="batch-register" aria-labelledby="register-title">
    <h2 id="register-title">Batch register <span class="record-count">{{ $batches->count() }}</span></h2>
    @forelse($batches as $batch)
        @php
            $roster = $members->get($batch->id, collect());
            $schedule = $lectures->get($batch->id, collect());
            $full = $roster->count() >= $batch->capacity;
            $eligible = $enrollments->where('course_id', $batch->course_id)->where('status', 'ongoing')
                ->whereNotIn('id', $roster->pluck('course_enrollment_id'))->reject(fn ($e) => $e->isPractical());
            $retry = old('_batch') == $batch->id;
        @endphp
        <details class="panel batch" @if($activeBatch == $batch->id) open @endif>
            <summary class="batch-heading">
                <i class="bi bi-collection batch-icon" aria-hidden="true"></i>
                <div class="batch-name">
                    <strong>{{ $batch->code }}</strong>
                    <small>Instructor · {{ $instructors->get($batch->instructor_id)?->name ?? 'Unavailable' }}</small>
                </div>
                <div class="batch-seats">
                    {{ $roster->count() }} of {{ $batch->capacity }} seats filled
                    <progress value="{{ $roster->count() }}" max="{{ $batch->capacity }}" aria-label="Seats filled"></progress>
                </div>
                <i class="bi bi-chevron-down batch-toggle" aria-hidden="true"></i>
            </summary>
            <div class="batch-content">
                <section>
                    <h3><i class="bi bi-people" aria-hidden="true"></i> Members <span class="record-count">{{ $roster->count() }}</span></h3>
                    <ul class="batch-list">
                        @forelse($roster as $member)
                            <li><i class="bi bi-person" aria-hidden="true"></i> {{ $labels[$member->course_enrollment_id] }}</li>
                        @empty
                            <li class="batch-hint">No members yet.</li>
                        @endforelse
                    </ul>
                    @if(!$full && $eligible->isNotEmpty())
                        <form class="batch-inline" method="post" action="{{ route('driving-records.member', $batch->id) }}">
                            @csrf
                            <input type="hidden" name="_batch" value="{{ $batch->id }}">
                            <label>Ongoing enrollment
                                <select class="form-select" name="course_enrollment_id" required>
                                    <option value="">Select trainee</option>
                                    @foreach($eligible as $enrollment)
                                        <option value="{{ $enrollment->id }}" @selected($retry && old('course_enrollment_id') == $enrollment->id)>{{ $labels[$enrollment->id] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <button class="btn btn-outline-primary"><i class="bi bi-person-plus" aria-hidden="true"></i> Add member</button>
                        </form>
                    @else
                        <p class="batch-hint">{{ $full ? 'All seats are filled.' : 'No additional ongoing TDC enrollments are available.' }}</p>
                    @endif
                    <details class="capacity-editor" @if($retry && $errors->has('capacity')) open @endif>
                        <summary><i class="bi bi-pencil" aria-hidden="true"></i> Edit capacity</summary>
                        <form class="batch-inline" method="post" action="{{ route('driving-records.capacity', $batch->id) }}">
                            @csrf
                            <input type="hidden" name="_batch" value="{{ $batch->id }}">
                            <label>Seat capacity
                                <input class="form-control" name="capacity" type="number" min="{{ max(1, $roster->count()) }}" max="65535" value="{{ $retry ? old('capacity', $batch->capacity) : $batch->capacity }}" required>
                            </label>
                            <button class="btn btn-outline-primary">Update capacity</button>
                        </form>
                    </details>
                </section>

                <section>
                    <h3><i class="bi bi-calendar3" aria-hidden="true"></i> Lectures <span class="record-count">{{ $schedule->count() }}</span></h3>
                    <ul class="batch-list">
                        @forelse($schedule as $lecture)
                            @php($room = $rooms->get($lecture->room_id))
                            <li>
                                <i class="bi bi-clock" aria-hidden="true"></i>
                                <div>
                                    <strong>{{ \Illuminate\Support\Carbon::parse($lecture->session_date)->format('M j, Y') }}</strong>
                                    · {{ substr($lecture->start_time, 0, 5) }}–{{ substr($lecture->end_time, 0, 5) }}
                                    <small>{{ $room ? $room->code.' · '.$room->name : 'Classroom unavailable' }}</small>
                                </div>
                            </li>
                        @empty
                            <li class="batch-hint"><i class="bi bi-calendar-event" aria-hidden="true"></i> No lectures scheduled.</li>
                        @endforelse
                    </ul>
                    @if($roster->isEmpty())
                        <p class="batch-hint">Add a member to schedule the first lecture.</p>
                    @elseif($availableRooms->where('capacity', '>=', $batch->capacity)->isEmpty())
                        <p class="batch-hint">No available classroom fits the batch capacity of {{ $batch->capacity }}. Check classroom availability or edit the batch capacity.</p>
                    @else
                        <form class="batch-lecture" method="post" action="{{ route('driving-records.lecture', $batch->id) }}">
                            @csrf
                            <input type="hidden" name="_batch" value="{{ $batch->id }}">
                            <label>Classroom
                                <select class="form-select" name="room_id" required>
                                    <option value="">Select classroom</option>
                                    @foreach($availableRooms as $option)
                                        <option value="{{ $option->id }}" @selected($retry && old('room_id') == $option->id) @disabled($option->capacity < $batch->capacity)>
                                            {{ $option->code }} · {{ $option->name }} ({{ $option->capacity }} seats)
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Lecture date
                                <input class="form-control" type="date" name="session_date" value="{{ $retry ? old('session_date') : '' }}" required>
                            </label>
                            <label>Start time
                                <input class="form-control" type="time" name="start_time" value="{{ $retry ? old('start_time') : '' }}" required>
                            </label>
                            <label>End time
                                <input class="form-control" type="time" name="end_time" value="{{ $retry ? old('end_time') : '' }}" required>
                            </label>
                            <button class="btn btn-accent"><i class="bi bi-calendar-plus" aria-hidden="true"></i> Schedule lecture</button>
                        </form>
                    @endif
                </section>
            </div>
        </details>
    @empty
        <div class="panel panel-pad batch-hint">No TDC batches have been created. Use the form above to create the first batch.</div>
    @endforelse
</section>
