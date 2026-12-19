import fr from '../../lang/fr.json';
import en from '../../lang/en.json';
import ar from '../../lang/ar.json';

const catalogs = { fr, en, ar };

export function tr(key, replacements = {}) {
    const locale = document.documentElement.lang || 'fr';
    let message = catalogs[locale]?.[key] ?? key;
    for (const [name, value] of Object.entries(replacements)) {
        message = message.split(':' + name).join(String(value ?? ''));
    }
    return message;
}

export const currentLocale = () => document.documentElement.lang || 'fr';
