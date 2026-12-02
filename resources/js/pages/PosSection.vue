<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import PosLayout from '@/layouts/PosLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';

defineProps<{ section: 'kitchen' | 'expenses' | 'customers' | 'loyalty' }>();
const { t } = useLocale();
</script>

<template>
    <Head :title="t(`nav.${section}`)" />
    <PosLayout>
        <main class="flex min-h-full w-full flex-col gap-4 p-4 sm:p-6">
            <header class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white px-5 py-4 shadow-xs">
                <h1 class="text-xl font-extrabold text-gray-900">{{ t(`nav.${section}`) }}</h1>
                <Link href="/customer-order" class="inline-flex items-center gap-2 rounded-xl bg-green-50 px-3 py-2 text-sm font-semibold text-green-800 hover:bg-green-100">
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    {{ t('pos.backToCategories') }}
                </Link>
            </header>
            <div class="flex-1 rounded-2xl border border-gray-200 bg-white" />
        </main>
    </PosLayout>
</template>
