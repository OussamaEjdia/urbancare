import { tr } from './i18n';
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

    document.querySelectorAll('[data-reaction-picker]').forEach((picker) => {
        const buttons = [...picker.querySelectorAll('[data-reaction-type]')];
        const message = picker.querySelector('[data-reaction-message]');
        let pending = false;

        buttons.forEach((button) => button.addEventListener('click', async () => {
            if (pending) return;
            pending = true;
            message.textContent = '';
            buttons.forEach((item) => { item.disabled = true; });

            try {
                const response = await fetch(picker.dataset.reactionUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf ?? '',
                    },
                    body: JSON.stringify({
                        target_type: picker.dataset.targetType,
                        target_id: Number(picker.dataset.targetId),
                        reaction_type: button.dataset.reactionType,
                    }),
                });
                if (!response.ok) throw new Error('Reaction request failed');
                const { summary } = await response.json();

                buttons.forEach((item) => {
                    const type = item.dataset.reactionType;
                    const count = summary.counts[type] ?? 0;
                    const selected = summary.selected === type;
                    item.querySelector('[data-reaction-count]').textContent = count;
                    item.classList.toggle('is-selected', selected);
                    item.setAttribute('aria-pressed', String(selected));
                    item.setAttribute('aria-label', item.dataset.reactionLabel + ' (' + count + ')');
                    if (selected) {
                        item.classList.remove('just-selected');
                        void item.offsetWidth;
                        item.classList.add('just-selected');
                    }
                });
                message.textContent = summary.selected ? tr("Réaction enregistrée.") : tr("Réaction retirée.");
            } catch {
                message.textContent = tr("Impossible de mettre à jour la réaction. Réessayez.");
            } finally {
                pending = false;
                buttons.forEach((item) => { item.disabled = false; });
            }
        }));
    });
});
