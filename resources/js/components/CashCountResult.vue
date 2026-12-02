<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import type { CashCount } from '@/types/cash-count';
import { CircleAlert, CircleCheck } from 'lucide-vue-next';

defineProps<{ result: CashCount }>();
const { locale, t } = useLocale();
const format = (value: number) =>
    new Intl.NumberFormat(locale.value, { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value) + ' DH';
const formatVariance = (value: string) => (Number(value) > 0 ? '+' : '') + format(Number(value));
</script>

<template>
    <div class="space-y-3" role="status">
        <dl class="space-y-2 rounded-xl bg-gray-50 p-3 text-sm text-gray-700">
            <div class="flex flex-wrap justify-between gap-2">
                <dt>{{ t('auth.countedCash') }}</dt>
                <dd class="font-bold">{{ format(Number(result.counted_cash)) }}</dd>
            </div>
            <div class="flex flex-wrap justify-between gap-2">
                <dt>{{ t('auth.cashTotal') }}</dt>
                <dd class="font-bold">{{ format(Number(result.expected_cash)) }}</dd>
            </div>
            <div class="flex flex-wrap justify-between gap-2">
                <dt>{{ t('auth.cashVariance') }}</dt>
                <dd class="font-bold" :class="Number(result.cash_variance) === 0 ? 'text-green-700' : 'text-red-700'">
                    {{ formatVariance(result.cash_variance) }}
                </dd>
            </div>
            <template v-if="result.counted_card !== null || Number(result.card_total) > 0">
                <div class="flex flex-wrap justify-between gap-2 border-t border-gray-200 pt-2">
                    <dt>{{ t('auth.countedCard') }}</dt>
                    <dd class="font-bold">{{ result.counted_card === null ? t('auth.cardNotCounted') : format(Number(result.counted_card)) }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2">
                    <dt>{{ t('auth.expectedCard') }}</dt>
                    <dd class="font-bold">{{ format(Number(result.card_total)) }}</dd>
                </div>
                <div v-if="result.card_variance !== null" class="flex flex-wrap justify-between gap-2">
                    <dt>{{ t('auth.cardVariance') }}</dt>
                    <dd class="font-bold" :class="Number(result.card_variance) === 0 ? 'text-green-700' : 'text-red-700'">
                        {{ formatVariance(result.card_variance) }}
                    </dd>
                </div>
            </template>
        </dl>
        <div
            class="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-3 font-bold"
            :class="result.outcome === 'balanced' ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-700'"
        >
            <span class="flex items-center gap-2">
                <CircleCheck v-if="result.outcome === 'balanced'" class="size-5" aria-hidden="true" />
                <CircleAlert v-else class="size-5" aria-hidden="true" />
                {{ t(`auth.countResult.${result.outcome}`) }}
            </span>
            <span v-if="result.outcome !== 'mixed' && result.outcome !== 'card_unverified'">{{ formatVariance(result.variance) }}</span>
        </div>
        <p
            v-if="result.print_result?.sales_status === 'failed' || result.print_result?.complimentary_status === 'failed'"
            role="alert"
            class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-semibold text-red-700"
        >
            {{ t('auth.shiftPrintFailed') }}
        </p>
    </div>
</template>
