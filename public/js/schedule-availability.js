const availability = document.querySelector('[data-availability]');

if (availability) {
    const form = availability.closest('form');
    const person = form.elements.namedItem(availability.dataset.person);
    const period = form.elements.namedItem(availability.dataset.period);
    const message = availability.querySelector('[data-availability-message]');
    const conflicts = availability.querySelector('[data-availability-conflicts]');
    const calendar = availability.querySelector('[data-availability-calendar]');
    const save = form.querySelector('button[type="submit"]');
    const emptyMessage = message.textContent;
    const fields = ['academic_term_id', 'teacher_id', 'section_id', 'subject_id', 'room_id', 'day', 'instructor_id',
        'vehicle_id', 'course_enrollment_id', 'session_date', 'status', 'start_time', 'end_time'];
    let pending;
    let timer;

    async function refresh() {
        const url = new URL(availability.dataset.availability, window.location.href);
        if (availability.dataset.record) {
            url.searchParams.set('record', availability.dataset.record);
        }
        for (const field of fields) {
            const value = form.elements.namedItem(field)?.value;
            if (value) url.searchParams.set(field, value);
        }

        const start = url.searchParams.get('start_time');
        const end = url.searchParams.get('end_time');
        const hasSlot = period.value && start && end && start < end;
        const hasPerson = Boolean(person.value);
        if (!hasPerson && !hasSlot) {
            message.textContent = emptyMessage;
            return;
        }

        const controller = new AbortController();
        pending = controller;
        message.textContent = 'Checking availability…';
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
            if (!response.ok) throw new Error('Availability request failed');

            const result = await response.json();
            if (controller.signal.aborted) return;

            const warnings = Object.values(result.conflicts);
            for (const warning of warnings) {
                const item = document.createElement('li');
                item.textContent = warning;
                conflicts.append(item);
            }
            conflicts.hidden = warnings.length === 0;
            save.disabled = warnings.length > 0;
            if (hasPerson) calendar.innerHTML = result.calendar;
            message.textContent = warnings.length > 0 ? 'Choose a different time or assignment.'
                : url.searchParams.get('status') === 'cancelled' ? 'Cancelled sessions release the time slot.'
                : hasSlot && hasPerson ? 'No conflicts for this time.'
                : hasPerson ? 'Choose a day and time to check for conflicts.' : emptyMessage;
        } catch {
            if (!controller.signal.aborted) {
                message.textContent = 'Availability could not be loaded. Conflicts will be checked when you save.';
            }
        }
    }

    function queueRefresh(event) {
        if (event && !fields.includes(event.target.name)) return;

        pending?.abort();
        clearTimeout(timer);
        conflicts.replaceChildren();
        conflicts.hidden = true;
        calendar.replaceChildren();
        save.disabled = false;
        timer = setTimeout(refresh, 180);
    }

    form.addEventListener('input', queueRefresh);
    form.addEventListener('change', queueRefresh);
    queueRefresh();
}
