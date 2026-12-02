<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import { formatPosDate } from '@/lib/ticket-clock';
import { Clock, Monitor, Wallet } from 'lucide-vue-next';

defineProps<{ registerName: string | null; openedAt: string; openingFloat: number | string }>();
const { locale, t } = useLocale();
</script>

<template>
    <dl class="space-y-3 text-sm">
        <div class="flex items-center gap-3">
            <Monitor class="size-9 shrink-0 rounded-xl bg-green-50 p-2 text-green-700" aria-hidden="true" />
            <div>
                <dt class="text-xs text-gray-600">{{ t('auth.registerName') }}</dt>
                <dd class="font-bold text-gray-900">{{ registerName ?? t('auth.unassignedRegister') }}</dd>
            </div>
        </div>
        <div class="rounded-xl bg-gray-50 p-3">
            <dt class="flex items-center gap-2 text-xs text-gray-600"><Clock class="size-4 text-green-700" aria-hidden="true" />{{ t('auth.openedAt') }}</dt>
            <dd class="mt-1 font-bold text-gray-900">
                {{ formatPosDate(openedAt) }}
            </dd>
        </div>
        <div class="rounded-xl border border-green-100 bg-green-50 p-3">
            <dt class="flex items-center gap-2 text-xs text-gray-600"><Wallet class="size-4 text-green-700" aria-hidden="true" />{{ t('auth.openingFloat') }}</dt>
            <dd class="mt-1 text-lg font-bold text-green-900">
                {{ new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(openingFloat)) }} DH
            </dd>
        </div>
    </dl>
</template>
