<section class="schedule-availability" aria-labelledby="availability-heading"
         data-availability="{{ route($cfg['route'].'.availability') }}"
         data-record="{{ $record->getKey() }}"
         data-person="{{ $driving ? 'instructor_id' : 'teacher_id' }}"
         data-period="{{ $driving ? 'session_date' : 'day' }}">
    <h2 class="form-section" id="availability-heading">{{ $driving ? 'Instructor' : 'Teacher' }} availability</h2>
    <p data-availability-message class="small text-secondary mt-2 mb-2" role="status">Choose {{ $driving ? 'an instructor' : 'a teacher' }} to see their timetable.</p>
    <ul data-availability-conflicts class="alert alert-danger schedule-conflicts" aria-live="polite" hidden></ul>
    <div data-availability-calendar></div>
</section>
@push('scripts')
    <script src="{{ asset('js/schedule-availability.js') }}" defer></script>
@endpush
