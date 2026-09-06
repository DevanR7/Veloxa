import { usePage } from '@inertiajs/vue3';

export function useTranslation() {
    const page = usePage();

    const __ = (key, replacements = {}, defaultText = null) => {
        const translations = page.props.translations || {};
        let translation = translations[key];

        if (translation === undefined) {
            translation = defaultText !== null ? defaultText : key;
        }

        if (typeof replacements === 'object' && replacements !== null) {
            Object.keys(replacements).forEach((placeholder) => {
                translation = String(translation).replace(`:${placeholder}`, replacements[placeholder]);
            });
        }

        return translation;
    };

    const currentLocale = () => page.props.locale || 'id';

    return {
        __,
        currentLocale,
    };
}

export default useTranslation;
