import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export function useI18n() {
    const page = usePage();
    const translations = computed(() => page.props.i18n?.translations ?? {});
    const currentLocale = computed(() => page.props.i18n?.locale ?? 'az');
    const t = (key, replacements = {}) => {
        let text = translations.value[key] ?? key;

        for (const [placeholder, value] of Object.entries(replacements)) {
            text = text.replace(`:${placeholder}`, String(value));
        }

        return text;
    };

    const upper = (text) => {
        if (text === null || text === undefined || text === '') {
            return '';
        }

        if (currentLocale.value === 'az') {
            return String(text).toLocaleUpperCase('az-Latn');
        }

        return String(text);
    };

    const tu = (key, replacements = {}) => upper(t(key, replacements));

    const localize = (value) => {
        if (value === null || value === undefined) {
            return '';
        }

        if (typeof value === 'string') {
            return value;
        }

        return value[currentLocale.value] ?? value.az ?? Object.values(value)[0] ?? '';
    };

    return { translations, currentLocale, t, tu, upper, localize };
}
