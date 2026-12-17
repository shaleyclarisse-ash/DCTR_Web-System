@if ($archived->isNotEmpty())
    <details class="panel panel-pad mt-3">
        <summary class="fw-semibold text-primary">
            <i class="bi bi-archive me-1" aria-hidden="true"></i>
            Quarterly grade archive
        </summary>
        <p class="small text-secondary mt-2">These read-only marks are excluded from term averages.</p>
        <div class="table-responsive">
            <table class="table" aria-label="Archived quarterly grades">
                <thead><tr>
                    <th scope="col">{{ isset($learners) ? 'Student' : 'Subject' }}</th>
                    @foreach (\App\Models\Grade::QUARTERS as $quarter)
                        <th scope="col">Q{{ $quarter }}</th>
                    @endforeach
                    <th scope="col">Average to date</th>
                    <th scope="col">Status</th>
                </tr></thead>
                <tbody>
                    @foreach ($archived as $key => $marks)
                        @php($quarters = $marks->keyBy('period'))
                        <tr>
                            <th scope="row">{{ isset($learners) ? $learners[$key]->student->full_name : $marks->first()->subject->name }}</th>
                            @foreach (\App\Models\Grade::QUARTERS as $quarter)
                                <td>{{ $quarters->get($quarter)?->grade ?? '—' }}</td>
                            @endforeach
                            <td>{{ number_format($marks->avg('grade'), 2) }}</td>
                            <td>{{ $quarters->count() === count(\App\Models\Grade::QUARTERS) ? 'Complete' : 'Incomplete' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
@endif
