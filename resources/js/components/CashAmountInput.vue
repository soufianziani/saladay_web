<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import { Delete, Keyboard } from 'lucide-vue-next';
import { onMounted, ref, useId } from 'vue';

const props = withDefaults(defineProps<{ label: string; disabled?: boolean; autofocus?: boolean }>(), { autofocus: true });
const amount = defineModel<string>({ required: true });
const { t } = useLocale();
const inputId = useId();
const input = ref<HTMLInputElement | null>(null);
const showKeypad = ref(false);

onMounted(() => {
    if (props.autofocus) input.value?.focus({ preventScroll: true });
});

function pressKey(key: string) {
    if (props.disabled) return;
    const value = amount.value;
    if (key === 'delete') {
        amount.value = value.slice(0, -1);
    } else if (key === ',') {
        if (!/[,.]/.test(value)) amount.value = (value || '0') + ',';
    } else {
        amount.value = value + key;
    }
}
</script>

<template>
    <div class="space-y-2">
        <label :for="inputId" class="block text-xs font-bold text-gray-700">{{ label }}</label>
        <div class="flex gap-2">
            <input
                :id="inputId"
                ref="input"
                v-model="amount"
                type="text"
                inputmode="decimal"
                autocomplete="off"
                required
                :disabled="disabled"
                class="min-w-0 flex-1 rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-base font-bold text-gray-900 focus:border-green-500 focus:outline-none"
                @keydown.stop
            />
            <button
                type="button"
                :aria-label="t('auth.cashKeypad')"
                :aria-expanded="showKeypad"
                :disabled="disabled"
                class="rounded-xl border border-gray-200 px-3 text-green-700 hover:bg-green-50"
                @click="showKeypad = !showKeypad"
            >
                <Keyboard class="size-5" aria-hidden="true" />
            </button>
        </div>
        <div v-if="showKeypad" class="grid grid-cols-3 gap-1.5">
            <button
                v-for="key in ['1', '2', '3', '4', '5', '6', '7', '8', '9', ',', '0', 'delete']"
                :key="key"
                type="button"
                :aria-label="key === 'delete' ? t('common.delete') : undefined"
                :disabled="disabled"
                class="flex h-9 items-center justify-center rounded-lg bg-gray-100 font-semibold text-gray-900 hover:bg-green-100"
                @click="pressKey(key)"
            >
                <Delete v-if="key === 'delete'" class="size-4" aria-hidden="true" />
                <template v-else>{{ key }}</template>
            </button>
        </div>
    </div>
</template>
