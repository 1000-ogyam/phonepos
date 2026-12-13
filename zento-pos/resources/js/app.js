

import Chart from 'chart.js/auto';
import Alpine from 'alpinejs';

window.Chart = Chart;

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    const focusKey = 'zento.live-focus';
    const saved = sessionStorage.getItem(focusKey);
    if (saved) {
        sessionStorage.removeItem(focusKey);
        const [name, pos] = saved.split('|');
        const field = document.querySelector(`form[data-live] [name="${CSS.escape(name)}"]`);
        if (field) {
            field.focus();
            const cursor = Number(pos);
            if (Number.isInteger(cursor) && field.setSelectionRange) {
                try { field.setSelectionRange(cursor, cursor); } catch (error) {}
            }
        }
    }

    document.querySelectorAll('form[data-live]').forEach((form) => {
        let timer;
        const submit = () => form.requestSubmit();
        form.addEventListener('input', (event) => {
            const field = event.target;
            if (!field.matches('input[type="search"], input[type="text"], input:not([type])')) return;
            sessionStorage.setItem(focusKey, `${field.name}|${field.selectionStart ?? ''}`);
            clearTimeout(timer);
            timer = setTimeout(submit, 280);
        });
        form.addEventListener('change', (event) => {
            if (event.target.matches('select, input[type="date"]')) submit();
        });
    });
});
