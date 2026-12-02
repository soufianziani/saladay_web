<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6">
        <div class="fixed inset-0 bg-black/45 backdrop-blur-xs" @click="$emit('close')"></div>
        <div
            class="relative z-10 flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl"
            :class="{ 'h-[min(42rem,90dvh)]': fixedHeight }"
        >
            <!-- Header -->
            <div class="flex shrink-0 items-center justify-between border-b border-gray-100 px-5 py-4">
                <div class="flex items-center space-x-2.5">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-green-100 text-green-600">
                        <UtensilsCrossed class="h-5 w-5" />
                    </div>
                    <h3 class="text-base font-extrabold text-gray-900">{{ t('invoice.chooseFromMenu') }}</h3>
                </div>
                <button
                    type="button"
                    @click="$emit('close')"
                    class="flex h-9 w-9 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700"
                    :aria-label="t('common.close')"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <!-- Search & Categories -->
            <div class="shrink-0 space-y-3 border-b border-gray-100 bg-gray-50/60 px-5 py-3">
                <div class="relative">
                    <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input
                        v-model="search"
                        type="text"
                        :placeholder="t('pos.searchPlaceholder')"
                        class="w-full rounded-xl border border-gray-200 bg-white py-2.5 pr-9 pl-9 text-sm text-gray-900 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:outline-none"
                    />
                    <button
                        v-if="search"
                        type="button"
                        @click="search = ''"
                        class="absolute top-1/2 right-3 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="flex gap-2 overflow-x-auto pb-1">
                    <button
                        type="button"
                        @click="selectedCategoryId = null"
                        :aria-pressed="selectedCategoryId === null"
                        :class="[
                            'shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-bold transition-colors',
                            selectedCategoryId === null
                                ? 'border-transparent bg-green-600 text-white shadow-xs'
                                : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-100',
                        ]"
                    >
                        {{ t('pos.all') }}
                    </button>
                    <button
                        v-for="cat in categories"
                        :key="cat.id"
                        type="button"
                        @click="selectedCategoryId = cat.id"
                        :aria-pressed="selectedCategoryId === cat.id"
                        :class="[
                            'shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-bold transition-colors',
                            selectedCategoryId === cat.id
                                ? 'border-transparent bg-green-600 text-white shadow-xs'
                                : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-100',
                        ]"
                    >
                        {{ cat.name }}
                    </button>
                </div>
            </div>

            <!-- Products Grid -->
            <div ref="productList" class="min-h-0 flex-1 overflow-y-auto p-5" :class="{ '[scrollbar-gutter:stable]': fixedHeight }">
                <div v-if="filteredProducts.length === 0" class="py-12 text-center text-sm text-gray-500">
                    {{ t('invoice.noProducts') }}
                </div>
                <div v-else class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                    <button
                        v-for="product in filteredProducts"
                        :key="product.id"
                        type="button"
                        @click="$emit('select', product)"
                        class="group flex flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white p-2.5 text-left shadow-2xs transition-all hover:border-green-400 hover:shadow-md active:scale-95"
                    >
                        <div class="mb-2 flex aspect-square w-full items-center justify-center overflow-hidden rounded-xl bg-gray-50 p-1">
                            <img
                                v-if="product.image_url"
                                :src="product.image_url"
                                :alt="product.name"
                                class="h-full w-full object-contain transition-transform duration-200 group-hover:scale-105"
                            />
                            <ImageIcon v-else class="h-8 w-8 text-gray-300" />
                        </div>
                        <p class="line-clamp-2 text-xs font-bold text-gray-900">{{ product.affichage_name || product.name }}</p>
                        <p class="mt-auto pt-1.5 text-xs font-extrabold text-green-600">{{ Number(product.price).toFixed(2) }} DH</p>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import { Image as ImageIcon, Search, UtensilsCrossed, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

export interface MenuProduct {
    id: number;
    name: string;
    affichage_name?: string | null;
    price: number | string;
    image_url?: string | null;
    category_id?: number;
    customization_options?: { side_sauce: boolean; offered_fries: boolean; sauce_mode: string; supplements: boolean };
    recipes?: unknown[];
}

export interface MenuCategory {
    id: number;
    name: string;
    products?: MenuProduct[];
}

const props = defineProps<{
    open: boolean;
    categories: MenuCategory[];
    fixedHeight?: boolean;
}>();

defineEmits<{
    (e: 'close'): void;
    (e: 'select', product: MenuProduct): void;
}>();

const { t } = useLocale();
const search = ref('');
const selectedCategoryId = ref<number | null>(null);
const productList = ref<HTMLDivElement | null>(null);

watch([selectedCategoryId, search], () => {
    if (props.fixedHeight && productList.value) productList.value.scrollTop = 0;
});

const filteredProducts = computed<MenuProduct[]>(() => {
    const q = search.value.trim().toLowerCase();
    const list: MenuProduct[] = [];
    for (const cat of props.categories) {
        if (selectedCategoryId.value !== null && cat.id !== selectedCategoryId.value) {
            continue;
        }
        for (const p of cat.products ?? []) {
            const label = (p.affichage_name || p.name).toLowerCase();
            if (!q || label.includes(q) || p.name.toLowerCase().includes(q)) {
                list.push(p);
            }
        }
    }
    return list;
});
</script>
