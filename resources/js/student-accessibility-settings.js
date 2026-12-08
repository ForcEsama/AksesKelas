import { registerPage } from './ak-lifecycle';

registerPage('student-accessibility-settings', () => {
const preview = document.querySelector('#accessibility-preview');
const form = document.querySelector('#accessibility-settings-form');

if (!preview || !form) return;
    const supportedValues = {
        font_family: ['poppins', 'system'],
        contrast_mode: ['standard', 'high'],
        line_spacing: ['normal', 'relaxed', 'wide'],
        paragraph_spacing: ['normal', 'relaxed', 'wide'],
    };

    function updatePreview(name, value) {
        if (name === 'font_size') {
            if (['default', 'large', 'larger'].includes(value)) {
                preview.dataset.fontSize = value;
            }

            return;
        }

        if (supportedValues[name]?.includes(value)) {
            const datasetKey = name.replace(/_([a-z])/g, (_, letter) => letter.toUpperCase());
            preview.dataset[datasetKey] = value;
        }
    }

    form.addEventListener('change', (event) => {
        if (event.target.name) {
            updatePreview(event.target.name, event.target.value);
        }
    });

    form.addEventListener('submit', (event) => {
        const submitter = event.submitter;

        if (submitter?.hasAttribute('data-reset-button') && !window.confirm('Kembalikan semua pengaturan ke nilai awal?')) {
            event.preventDefault();
            return;
        }

        form.querySelectorAll('button[type="submit"]').forEach((button) => {
            button.disabled = true;
        });

        const label = submitter?.querySelector('span');
        if (label) {
            label.textContent = submitter.hasAttribute('data-reset-button') ? 'Mengatur ulang…' : 'Menyimpan…';
        }
    });
});
