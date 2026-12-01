import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { fr } from '@/i18n/fr';
import { en } from '@/i18n/en';
import type { SupportedLocale, TranslationSchema } from '@/i18n/schema';

const dictionaries: Record<SupportedLocale, TranslationSchema> = { fr, en };

const currentLocale = ref<SupportedLocale>('fr');
const isSavingLocale = ref(false);
let initialized = false;
let requestCounter = 0;

function normalizeLocale(raw: unknown): SupportedLocale {
    return raw === 'en' ? 'en' : 'fr';
}

export function useLocale() {
    const page = usePage();

    if (!initialized) {
        currentLocale.value = normalizeLocale((page.props as Record<string, unknown>).locale);
        watch(
            () => (page.props as Record<string, unknown>).locale,
            (next) => {
                if (!isSavingLocale.value) {
                    currentLocale.value = normalizeLocale(next);
                }
            }
        );
        initialized = true;
    }

    const messages = computed<TranslationSchema>(() => dictionaries[currentLocale.value]);

    const resolvePath = (dict: TranslationSchema, path: string): string | null => {
        const parts = path.split('.');
        let cursor: unknown = dict;
        for (const part of parts) {
            if (cursor && typeof cursor === 'object' && part in cursor) {
                cursor = (cursor as Record<string, unknown>)[part];
            } else {
                return null;
            }
        }
        return typeof cursor === 'string' ? cursor : null;
    };

    const t = (path: string, params?: Record<string, string | number>): string => {
        let text = resolvePath(messages.value, path) ?? resolvePath(fr, path) ?? path;
        if (params) {
            for (const [k, v] of Object.entries(params)) {
                text = text.replaceAll(`{${k}}`, String(v));
            }
        }
        return text;
    };

    const setLocale = async (nextLocale: SupportedLocale): Promise<{ ok: boolean; error?: string }> => {
        if (nextLocale === currentLocale.value || isSavingLocale.value) {
            return { ok: true };
        }

        const previous = currentLocale.value;
        const reqId = ++requestCounter;
        currentLocale.value = nextLocale;
        isSavingLocale.value = true;

        try {
            const res = await axios.post('/pos/locale', { locale: nextLocale });
            if (reqId === requestCounter && res.data?.locale) {
                currentLocale.value = normalizeLocale(res.data.locale);
            }
            return { ok: true };
        } catch {
            if (reqId === requestCounter) {
                currentLocale.value = previous;
            }
            return {
                ok: false,
                error: dictionaries[previous].common.localeSaveFailed,
            };
        } finally {
            if (reqId === requestCounter) {
                isSavingLocale.value = false;
            }
        }
    };

    return {
        locale: currentLocale,
        isSavingLocale,
        messages,
        t,
        setLocale,
    };
}
