<template>
    <div
        class="inline-flex items-center rounded-lg border border-gray-200 bg-gray-100 p-0.5 select-none"
        role="group"
        aria-label="Language switcher"
    >
        <button
            v-for="lang in langs"
            :key="lang"
            type="button"
            :disabled="isSavingLocale"
            @click="onSelect(lang)"
            :class="[
                'rounded-md font-bold uppercase transition-all',
                compact ? 'px-1.5 py-0.5 text-[10px]' : 'px-2.5 py-1 text-xs',
                locale === lang
                    ? 'bg-green-600 text-white shadow-xs'
                    : 'text-gray-600 hover:bg-white hover:text-gray-900',
                isSavingLocale ? 'opacity-70 cursor-wait' : 'cursor-pointer',
            ]"
        >
            {{ lang }}
        </button>
    </div>
</template>

<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import type { SupportedLocale } from '@/i18n/schema';

defineProps<{
    compact?: boolean;
}>();

const emit = defineEmits<{
    (e: 'error', message: string): void;
}>();

const { locale, isSavingLocale, setLocale } = useLocale();
const langs: SupportedLocale[] = ['fr', 'en'];

const onSelect = async (lang: SupportedLocale) => {
    const res = await setLocale(lang);
    if (!res.ok && res.error) {
        emit('error', res.error);
    }
};
</script>
