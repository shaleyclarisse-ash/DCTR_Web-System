@php
    $slots = $events->sortBy([['start', 'asc'], ['end', 'asc']])->groupBy(fn ($event) => $event['start'].'|'.$event['end']);
    $selectedDay = $selectedDay ?? null;
    $hasSelectedTime = isset($selectedStart, $selectedEnd) && $selectedStart < $selectedEnd;
    $formatTime = fn ($time) => \Illuminate\Support\Carbon::createFromFormat('H:i', $time)->format('g:i A');
@endphp
<div class="timetable-scroll" role="region" aria-label="Weekly timetable" tabindex="0">
    <table class="timetable">
        <thead>
            <tr>
                <th scope="col" class="timetable-time">Time</th>
                @foreach ($days as $day => $label)
                    <th scope="col" @class(['timetable-selected-day' => $day === $selectedDay])>
                        {{ $label }}
                        @isset($addSlot)
                            <a class="timetable-add-day" href="{{ $addSlot($day) }}" aria-label="Add a booking on {{ $label }}" title="Add a booking">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                            </a>
                        @endisset
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($slots as $slot => $entries)
                @php
                    [$start, $end] = explode('|', $slot);
                    $entriesByDay = $entries->groupBy('day');
                @endphp
                <tr>
                    <th scope="row" class="timetable-time">{{ $formatTime($start) }}<br>{{ $formatTime($end) }}</th>
                    @foreach ($days as $day => $label)
                        <td @class(['timetable-selected-day' => $day === $selectedDay])>
                            @forelse ($entriesByDay->get($day, []) as $event)
                                @php $overlaps = $hasSelectedTime && $day === $selectedDay && $start < $selectedEnd && $end > $selectedStart; @endphp
                                <div @class(['timetable-booking', 'timetable-booking-muted' => $event['muted'] ?? false, 'timetable-booking-conflict' => $overlaps])>
                                    @if ($event['href'])
                                        <a class="timetable-subject" href="{{ $event['href'] }}">{{ $event['title'] }}</a>
                                    @else
                                        <strong class="timetable-subject">{{ $event['title'] }}</strong>
                                    @endif
                                    @foreach ($event['details'] as $detail)
                                        <span>{{ $detail }}</span>
                                    @endforeach
                                    @if ($overlaps)
                                        <span class="timetable-conflict-label">Overlaps selected time</span>
                                    @endif
                                </div>
                            @empty
                                @isset($addSlot)
                                    <a class="timetable-add-slot" href="{{ $addSlot($day, $start, $end) }}"
                                       aria-label="Add a booking on {{ $label }} from {{ $formatTime($start) }} to {{ $formatTime($end) }}" title="Add a booking">
                                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                    </a>
                                @endisset
                            @endforelse
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td class="empty" colspan="{{ count($days) + 1 }}">{{ $emptyMessage ?? 'No classes scheduled.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
