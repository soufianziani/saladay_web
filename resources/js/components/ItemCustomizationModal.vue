<template>
    <div v-if="open && product" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/45 backdrop-blur-xs" @click="$emit('close')"></div>
        <div class="relative z-10 flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div>
                    <h3 class="text-base font-extrabold text-gray-900">{{ product.affichage_name || product.name }}</h3>
                    <p class="text-xs font-semibold text-green-600">{{ Number(product.price).toFixed(2) }} DH</p>
                </div>
                <button type="button" @click="$emit('close')" class="rounded-full p-1.5 text-gray-400 hover:bg-gray-100">
                    <X class="h-5 w-5" />
                </button>
            </div>

            <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-5">
                <!-- Removable Ingredients -->
                <div v-if="removableRecipes.length > 0">
                    <h4 class="mb-2 text-xs font-extrabold tracking-wide text-gray-600 uppercase">Retraits / Removals</h4>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="r in removableRecipes"
                            :key="r.ingredient_id"
                            type="button"
                            @click="toggleRemoveIngredient(r)"
                            :class="[
                                'rounded-xl border px-3 py-2 text-xs font-bold transition-all',
                                removedIds.includes(r.ingredient_id)
                                    ? 'border-red-500 bg-red-50 text-red-700'
                                    : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100',
                            ]"
                        >
                            {{ r.removal_label || `SANS ${r.ingredient?.name?.toUpperCase()}` }}
                        </button>
                    </div>
                </div>

                <!-- Cheese Supplement (only if product has cheese or burger/taco) -->
                <div v-if="hasCheeseOption">
                    <h4 class="mb-2 text-xs font-extrabold tracking-wide text-gray-600 uppercase">Fromage</h4>
                    <button
                        type="button"
                        :disabled="removedCheese"
                        @click="extraCheddar = !extraCheddar"
                        :class="[
                            'rounded-xl border px-3.5 py-2 text-xs font-bold transition-all disabled:cursor-not-allowed disabled:opacity-40',
                            extraCheddar
                                ? 'border-green-600 bg-green-600 text-white'
                                : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100',
                        ]"
                    >
                        SUPPLÉMENT CHEDDAR (+3.00 DH)
                    </button>
                </div>

                <!-- Sauces -->
                <div v-if="hasSaucesInRecipe && sauces.length > 0" class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-extrabold tracking-wide text-gray-600 uppercase">
                            Sauces (3 gratuites, +3 DH / sup.)
                        </h4>
                        <button
                            type="button"
                            @click="toggleRemoveAllSauces"
                            :class="[
                                'rounded-lg border px-2.5 py-1 text-[11px] font-bold transition-all',
                                removeAllSauces
                                    ? 'border-red-500 bg-red-50 text-red-700'
                                    : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50',
                            ]"
                        >
                            SANS SAUCE
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <button
                            v-for="s in sauces"
                            :key="s.id"
                            type="button"
                            :disabled="removeAllSauces"
                            @click="toggleSauce(s.id)"
                            :class="[
                                'rounded-xl border px-2.5 py-2 text-xs font-bold transition-all disabled:opacity-40',
                                selectedSauceIds.includes(s.id)
                                    ? 'border-green-600 bg-green-600 text-white'
                                    : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100',
                            ]"
                        >
                            {{ s.name.replace('Sauce ', '') }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-gray-100 bg-gray-50 px-5 py-4">
                <div>
                    <p class="text-[11px] text-gray-500">Total unitaire</p>
                    <p class="text-base font-extrabold text-green-600">{{ finalUnitPrice.toFixed(2) }} DH</p>
                </div>
                <button
                    type="button"
                    @click="confirmSelection"
                    class="rounded-xl bg-green-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-green-700"
                >
                    {{ t('common.confirm') }}
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import { X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    open: boolean;
    product: any | null;
    sauces: { id: number; name: string; slug: string }[];
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'confirm', payload: {
        removed_ingredient_ids: number[];
        remove_all_sauces: boolean;
        selected_sauce_ids: number[];
        extra_cheddar: boolean;
        extra_price: number;
        summary: string;
    }): void;
}>();

const { t } = useLocale();
const removedIds = ref<number[]>([]);
const removeAllSauces = ref(false);
const selectedSauceIds = ref<number[]>([]);
const extraCheddar = ref(false);

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            removedIds.value = [];
            removeAllSauces.value = false;
            selectedSauceIds.value = [];
            extraCheddar.value = false;
        }
    }
);

const recipes = computed<any[]>(() => props.product?.recipes ?? []);
const removableRecipes = computed(() => recipes.value.filter((r) => r.is_removable && r.role !== 'sauce'));
const hasCheeseOption = computed(() => recipes.value.some((r) => r.role === 'cheese'));
const hasSaucesInRecipe = computed(() => recipes.value.some((r) => r.role === 'sauce'));
const cheeseIds = computed(() => recipes.value.filter((r) => r.role === 'cheese').map((r) => r.ingredient_id));
const removedCheese = computed(() => removedIds.value.some((id) => cheeseIds.value.includes(id)));

const toggleRemoveIngredient = (r: any) => {
    const idx = removedIds.value.indexOf(r.ingredient_id);
    if (idx >= 0) {
        removedIds.value.splice(idx, 1);
    } else {
        removedIds.value.push(r.ingredient_id);
        if (r.role === 'cheese') {
            extraCheddar.value = false;
        }
    }
};

const toggleRemoveAllSauces = () => {
    removeAllSauces.value = !removeAllSauces.value;
    if (removeAllSauces.value) {
        selectedSauceIds.value = [];
    }
};

const toggleSauce = (id: number) => {
    if (removeAllSauces.value) return;
    const idx = selectedSauceIds.value.indexOf(id);
    if (idx >= 0) {
        selectedSauceIds.value.splice(idx, 1);
    } else {
        selectedSauceIds.value.push(id);
    }
};

const extraPrice = computed(() => {
    const extraSauces = Math.max(0, selectedSauceIds.value.length - 3) * 3;
    const cheddar = extraCheddar.value ? 3 : 0;
    return extraSauces + cheddar;
});

const finalUnitPrice = computed(() => Number(props.product?.price ?? 0) + extraPrice.value);

const confirmSelection = () => {
    const parts: string[] = [];
    for (const r of removableRecipes.value) {
        if (removedIds.value.includes(r.ingredient_id)) {
            parts.push(r.removal_label || `SANS ${r.ingredient?.name?.toUpperCase()}`);
        }
    }
    if (removeAllSauces.value) {
        parts.push('SANS SAUCE');
    } else if (selectedSauceIds.value.length > 0) {
        const names = props.sauces
            .filter((s) => selectedSauceIds.value.includes(s.id))
            .map((s) => s.name.replace('Sauce ', '').toUpperCase());
        parts.push(`SAUCES: ${names.join(', ')}`);
    }
    if (extraCheddar.value) {
        parts.push('SUPPLÉMENT CHEDDAR');
    }

    emit('confirm', {
        removed_ingredient_ids: [...removedIds.value],
        remove_all_sauces: removeAllSauces.value,
        selected_sauce_ids: [...selectedSauceIds.value],
        extra_cheddar: extraCheddar.value,
        extra_price: extraPrice.value,
        summary: parts.join(' • '),
    });
};
</script>
