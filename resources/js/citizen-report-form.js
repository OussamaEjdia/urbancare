document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-report-form]');
    if (!form) return;
    const steps = [...form.querySelectorAll('[data-report-step]')];
    const indicators = [...form.querySelectorAll('[data-step-indicator]')];
    const back = form.querySelector('[data-report-back]');
    const next = form.querySelector('[data-report-next]');
    const submit = form.querySelector('[data-report-submit]');
    let current = 0;

    const show = (index, focus = false) => {
        current = index;
        steps.forEach((step, i) => { step.hidden = i !== index; });
        indicators.forEach((item, i) => {
            if (i === index) item.setAttribute('aria-current', 'step');
            else item.removeAttribute('aria-current');
        });
        back.hidden = index === 0;
        next.hidden = index === steps.length - 1;
        submit.hidden = index !== steps.length - 1;
        if (focus) {
            const heading = steps[index].querySelector('h3');
            heading.tabIndex = -1;
            heading.focus();
        }
    };
    const validate = (step) => {
        const invalid = [...step.querySelectorAll('input, select, textarea')].find((field) => !field.checkValidity());
        if (invalid) { invalid.reportValidity(); return false; }
        return true;
    };
    const errorStep = steps.findIndex((step) => step.querySelector('.field-error'));
    const mapError = form.querySelector('.report-map .field-error');
    form.querySelector('[data-report-steps]').hidden = false;
    show(errorStep >= 0 ? errorStep : mapError ? 1 : 0);
    next.addEventListener('click', () => {
        if (validate(steps[current])) show(Math.min(current + 1, steps.length - 1), true);
    });
    back.addEventListener('click', () => show(Math.max(current - 1, 0), true));
    form.addEventListener('submit', (event) => {
        const invalidIndex = steps.findIndex((step) => [...step.querySelectorAll('input, select, textarea')].some((field) => !field.checkValidity()));
        if (invalidIndex >= 0) {
            event.preventDefault();
            show(invalidIndex, true);
            validate(steps[invalidIndex]);
        }
    });
});