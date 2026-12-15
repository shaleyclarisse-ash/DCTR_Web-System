(() => {
    const form = document.getElementById('driving-assessment');
    if (!form) return;

    const enrollment = form.elements.course_enrollment_id;
    const date = form.elements.exam_date;
    const hint = document.getElementById('assessment-date-hint');
    const submit = form.querySelector('button');

    function updateEligibility() {
        date.min = enrollment.selectedOptions[0]?.dataset.earliest || '';
        const tooEarly = date.validity.rangeUnderflow;
        submit.disabled = !date.min || !date.validity.valid;
        hint.classList.toggle('text-danger', tooEarly || date.validity.rangeOverflow);
        hint.textContent = date.validity.rangeOverflow ? 'The assessment date cannot be in the future.'
            : date.min ? 'Earliest assessment date is ' + date.min + '.'
            : 'Choose an eligible enrollment to check the assessment date.';
    }

    enrollment.addEventListener('change', updateEligibility);
    date.addEventListener('input', updateEligibility);
    updateEligibility();
})();
