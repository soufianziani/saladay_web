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

                <!-- Default Included Sauces (keep, or click to remove individual default sauce) -->
                <div v-if="defaultSauceRecipes.length > 0 && !removeAllSauces && selectedSauceIds.length === 0">
                    <h4 class="mb-2 text-xs font-extrabold tracking-wide text-gray-600 uppercase">
                        Sauces incluses par défaut (cliquer pour retirer)
                    </h4>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="r in defaultSauceRecipes"
                            :key="r.ingredient_id"
                            type="button"
                            @click="toggleRemoveIngredient(r)"
                            :class="[
                                'rounded-xl border px-3 py-2 text-xs font-bold transition-all',
                                removedIds.includes(r.ingredient_id)
                                    ? 'border-red-500 bg-red-50 text-red-700'
                                    : 'border-green-500 bg-green-50 text-green-800 hover:bg-green-100',
                            ]"
                        >
                            {{
                                removedIds.includes(r.ingredient_id)
                                    ? (r.removal_label || `SANS SAUCE ${r.ingredient?.name?.replace('Sauce ', '').toUpperCase()}`)
                                    : `✓ ${r.ingredient?.name?.replace('Sauce ', '')}`
                            }}
                        </button>
                    </div>
                </div>

                <!-- Paid Supplements (DB prices) -->
                <div v-if="availableSupplements.length > 0">
                    <h4 class="mb-2 text-xs font-extrabold tracking-wide text-gray-600 uppercase">Suppléments</h4>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="sup in availableSupplements"
                            :key="sup.id"
                            type="button"
                            :disabled="(isCheddarSupplement(sup) && removedCheese) || (sup.name.toLowerCase() === 'sauce' && removeAllSauces)"
                            @click="toggleSupplement(sup)"
                            :class="[
                                'rounded-xl border px-3 py-2 text-xs font-bold transition-all disabled:cursor-not-allowed disabled:opacity-40',
                                isSupplementSelected(sup.id)
                                    ? 'border-green-600 bg-green-600 text-white'
                                    : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100',
                            ]"
                        >
                            + {{ sup.name.toLowerCase() === 'sauce' ? 'Pot de sauce à part' : (sup.affichage_name || sup.name) }} (+{{ Number(sup.price).toFixed(2) }} DH)
                        </button>
                    </div>
                </div>
                <div v-else-if="hasCheeseOption">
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
    supplements?: { id: number; name: string; affichage_name?: string; price: number }[];
    initialCustomization?: {
        removed_ingredient_ids?: number[];
        remove_all_sauces?: boolean;
        selected_sauce_ids?: number[];
        extra_cheddar?: boolean;
        supplement_product_ids?: number[];
    } | null;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'confirm', payload: {
        removed_ingredient_ids: number[];
        remove_all_sauces: boolean;
        selected_sauce_ids: number[];
        extra_cheddar: boolean;
        supplement_product_ids: number[];
        extra_price: number;
        summary: string;
    }): void;
}>();

const { t } = useLocale();
const removedIds = ref<number[]>([]);
const removeAllSauces = ref(false);
const selectedSauceIds = ref<number[]>([]);
const extraCheddar = ref(false);
const selectedSupplementIds = ref<number[]>([]);

watch(
    [() => props.open, () => props.initialCustomization, () => props.product],
    ([isOpen]) => {
        if (isOpen) {
            const init = props.initialCustomization;
            removedIds.value = [...(init?.removed_ingredient_ids ?? [])];
            removeAllSauces.value = Boolean(init?.remove_all_sauces ?? false);
            selectedSauceIds.value = [...(init?.selected_sauce_ids ?? [])];
            extraCheddar.value = Boolean(init?.extra_cheddar ?? false);
            selectedSupplementIds.value = [...(init?.supplement_product_ids ?? [])];
        }
    }
);

const recipes = computed<any[]>(() => props.product?.recipes ?? []);
const removableRecipes = computed(() => recipes.value.filter((r) => r.is_removable && r.role !== 'sauce'));
const defaultSauceRecipes = computed(() => recipes.value.filter((r) => r.is_removable && r.role === 'sauce'));
const hasCheeseOption = computed(() => recipes.value.some((r) => r.role === 'cheese'));
const hasSaucesInRecipe = computed(() => recipes.value.some((r) => r.role === 'sauce'));
const cheeseIds = computed(() => recipes.value.filter((r) => r.role === 'cheese').map((r) => r.ingredient_id));
const removedCheese = computed(() => removedIds.value.some((id) => cheeseIds.value.includes(id)));
const availableSupplements = computed(() => props.supplements ?? []);

const isCheddarSupplement = (sup: { name: string }) => sup.name.toLowerCase() === 'cheddar';
const isSupplementSelected = (id: number) => selectedSupplementIds.value.includes(id);

const toggleSupplement = (sup: { id: number; name: string }) => {
    if (isCheddarSupplement(sup) && removedCheese.value) return;
    const idx = selectedSupplementIds.value.indexOf(sup.id);
    if (idx >= 0) {
        selectedSupplementIds.value.splice(idx, 1);
    } else {
        selectedSupplementIds.value.push(sup.id);
    }
};

const toggleRemoveIngredient = (r: any) => {
    const idx = removedIds.value.indexOf(r.ingredient_id);
    if (idx >= 0) {
        removedIds.value.splice(idx, 1);
    } else {
        removedIds.value.push(r.ingredient_id);
        if (r.role === 'cheese') {
            extraCheddar.value = false;
            const cheddarSupIds = availableSupplements.value.filter(isCheddarSupplement).map((s) => s.id);
            selectedSupplementIds.value = selectedSupplementIds.value.filter((id) => !cheddarSupIds.includes(id));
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
        // Clear individual default sauce removals when explicitly choosing replacement sauces
        const defaultSauceIds = defaultSauceRecipes.value.map((r) => r.ingredient_id);
        removedIds.value = removedIds.value.filter((rid) => !defaultSauceIds.includes(rid));
    }
};

const extraPrice = computed(() => {
    const extraSauces = Math.max(0, selectedSauceIds.value.length - 3) * 3;
    const cheddar = extraCheddar.value ? 3 : 0;
    const supTotal = availableSupplements.value
        .filter((s) => selectedSupplementIds.value.includes(s.id))
        .reduce((sum, s) => sum + Number(s.price), 0);
    return extraSauces + cheddar + supTotal;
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
        parts.push(`SAUCES CHOISIES: ${names.join(', ')}`);
    } else {
        for (const r of defaultSauceRecipes.value) {
            if (removedIds.value.includes(r.ingredient_id)) {
                parts.push(r.removal_label || `SANS SAUCE ${r.ingredient?.name?.replace('Sauce ', '').toUpperCase()}`);
            }
        }
    }
    if (extraCheddar.value) {
        parts.push('SUPPLÉMENT CHEDDAR');
    }
    for (const sup of availableSupplements.value) {
        if (selectedSupplementIds.value.includes(sup.id)) {
            parts.push(`SUPPLÉMENT ${(sup.affichage_name || sup.name).toUpperCase()}`);
        }
    }

    emit('confirm', {
        removed_ingredient_ids: [...removedIds.value],
        remove_all_sauces: removeAllSauces.value,
        selected_sauce_ids: [...selectedSauceIds.value],
        extra_cheddar: extraCheddar.value,
        supplement_product_ids: [...selectedSupplementIds.value],
        extra_price: extraPrice.value,
        summary: parts.join(' • '),
    });
};
</script>
