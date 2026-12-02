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
                    <h4 class="mb-2 text-xs font-extrabold tracking-wide text-gray-600 uppercase">Retirer des ingrédients</h4>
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
                            {{ options.offered_fries && r.ingredient?.slug === 'frites' ? 'Sans frites à l’intérieur' : (r.removal_label || `SANS ${r.ingredient?.name?.toUpperCase()}`) }}
                        </button>
                    </div>
                </div>

                <!-- Default Included Sauces (keep, or click to remove individual default sauce) -->
                <div v-if="defaultSauceRecipes.length > 0">
                    <h4 class="mb-2 text-xs font-extrabold tracking-wide text-gray-600 uppercase">
                        Sauces incluses par défaut (cliquer pour retirer)
                    </h4>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="r in defaultSauceRecipes"
                            :key="r.ingredient_id"
                            type="button"
                            :aria-pressed="isDefaultSauceIncluded(r.ingredient_id)"
                            @click="options.sauce_mode === 'replace' ? toggleSauce(r.ingredient_id) : toggleRemoveIngredient(r)"
                            :class="[
                                'rounded-xl border px-3 py-2 text-xs font-bold transition-all',
                                isDefaultSauceIncluded(r.ingredient_id)
                                    ? 'border-green-500 bg-green-50 text-green-800 hover:bg-green-100'
                                    : 'border-red-500 bg-red-50 text-red-700',
                            ]"
                        >
                            {{ isDefaultSauceIncluded(r.ingredient_id) ? '✓ ' : '' }}{{ r.ingredient?.name?.replace('Sauce ', '') }}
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
                            :disabled="isCheddarSupplement(sup) && removedCheese"
                            @click="toggleSupplement(sup)"
                            :class="[
                                'rounded-xl border px-3 py-2 text-xs font-bold transition-all disabled:cursor-not-allowed disabled:opacity-40',
                                isSupplementSelected(sup.id)
                                    ? 'border-green-600 bg-green-600 text-white'
                                    : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100',
                            ]"
                        >
                            + {{ sup.affichage_name || sup.name }} (+{{ Number(sup.price).toFixed(2) }} DH)
                        </button>
                    </div>
                </div>
                <div v-else-if="options.supplements && hasCheeseOption">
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
                <div v-if="options.sauce_mode !== 'none' && sauces.length > 0" class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-extrabold tracking-wide text-gray-600 uppercase">
                            {{ sauceHeading }}
                        </h4>
                        <button
                            v-if="options.max_sauces === null"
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
                            v-for="s in selectableSauces"
                            :key="s.id"
                            type="button"
                            @click="toggleSauce(s.id)"
                            :class="[
                                'rounded-xl border px-2.5 py-2 text-xs font-bold transition-all disabled:opacity-40',
                                chosenSauceIds.includes(s.id)
                                    ? 'border-green-600 bg-green-600 text-white'
                                    : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100',
                            ]"
                        >
                            {{ s.name.replace('Sauce ', '') }}
                        </button>
                    </div>
                </div>

                <div v-if="options.side_sauce || options.offered_fries" class="space-y-2">
                    <h4 v-if="options.side_sauce" class="text-xs font-extrabold text-gray-600 uppercase">
                        {{ options.paid_sauce_pot ? 'Choisir la sauce du pot' : 'Sauce offerte à part' }}
                    </h4>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="sauce in (options.paid_sauce_pot ? sauces : sideSauces)"
                            :key="sauce.id"
                            type="button"
                            class="rounded-xl border px-3 py-2 text-xs font-bold"
                            :class="sideSauceId === sauce.id ? 'border-green-600 bg-green-600 text-white' : 'border-gray-200 bg-white text-gray-700'"
                            :aria-pressed="sideSauceId === sauce.id"
                            @click="sideSauceId = sideSauceId === sauce.id ? null : sauce.id"
                        >{{ sauce.name.replace('Sauce ', '') }}</button>
                        <button
                            v-if="options.offered_fries"
                            type="button"
                            class="rounded-xl border px-3 py-2 text-xs font-bold"
                            :class="withoutSideFries ? 'border-red-500 bg-red-50 text-red-700' : 'border-gray-200 bg-white text-gray-700'"
                            :aria-pressed="withoutSideFries"
                            @click="withoutSideFries = !withoutSideFries"
                        >Sans frites</button>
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
                    :disabled="options.paid_sauce_pot && sideSauceId === null"
                    class="rounded-xl bg-green-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-green-700 disabled:opacity-50"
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
        side_sauce_id?: number | null;
        without_side_fries?: boolean;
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
        side_sauce_id: number | null;
        without_side_fries: boolean;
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
const sideSauceId = ref<number | null>(null);
const withoutSideFries = ref(false);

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
            sideSauceId.value = init?.side_sauce_id ?? null;
            withoutSideFries.value = init?.without_side_fries ?? false;
        }
    }
);

const recipes = computed<any[]>(() => props.product?.recipes ?? []);
const removableRecipes = computed(() => {
    const category = props.product?.category?.name;
    const ingredients = recipes.value.filter((r) => r.is_removable && r.role !== 'sauce');
    if (category === 'Taco Bowl') return [];
    if (category === 'Tafrnout') return ingredients.filter((r) => ['laitue', 'cheddar'].includes(r.ingredient?.slug));
    if (category === 'Taco Day') return ingredients.filter((r) => ['frites', 'cheddar'].includes(r.ingredient?.slug));
    return ingredients;
});
const defaultSauceRecipes = computed(() => recipes.value.filter((r) => r.is_removable && r.role === 'sauce'));
const hasCheeseOption = computed(() => recipes.value.some((r) => r.role === 'cheese'));
const options = computed(() => props.product?.customization_options ?? {
    supplements: false, sauce_mode: 'none', free_sauces: 0, max_sauces: null, side_sauce: false, offered_fries: false, sauce_price: 3, paid_sauce_pot: false,
});
const defaultSauceIds = computed<number[]>(() => recipes.value.filter((r) => r.role === 'sauce').map((r) => r.ingredient_id));
const chosenSauceIds = computed(() => removeAllSauces.value ? [] : options.value.sauce_mode === 'replace' && selectedSauceIds.value.length === 0
    ? defaultSauceIds.value.filter((id) => !removedIds.value.includes(id)) : selectedSauceIds.value);
const isDefaultSauceIncluded = (id: number) => !removeAllSauces.value && (options.value.sauce_mode === 'replace'
    ? chosenSauceIds.value.includes(id) : !removedIds.value.includes(id));
const sideSauces = computed(() => props.sauces.filter((sauce) => ['sauce-ketchup', 'sauce-mayonnaise'].includes(sauce.slug)));
const selectableSauces = computed(() => options.value.max_sauces === 1
    ? props.sauces.filter((sauce) => !sideSauces.value.some((included) => included.id === sauce.id))
    : options.value.sauce_mode === 'replace' ? props.sauces.filter((sauce) => !defaultSauceIds.value.includes(sauce.id)) : props.sauces);
const sauceHeading = computed(() => {
    if (options.value.max_sauces === 1) return 'Mayonnaise et ketchup inclus · une autre sauce offerte';
    const price = Number(options.value.sauce_price).toFixed(2).replace('.', ',');
    if (options.value.sauce_mode === 'add') return `Sauces supplémentaires (+${price} DH chacune)`;
    return `Sauces au choix (3 offertes, +${price} DH par sauce supplémentaire)`;
});
const cheeseIds = computed(() => recipes.value.filter((r) => r.role === 'cheese').map((r) => r.ingredient_id));
const removedCheese = computed(() => removedIds.value.some((id) => cheeseIds.value.includes(id)));
const availableSupplements = computed(() => options.value.supplements ? (props.supplements ?? []) : []);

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
    const previous = chosenSauceIds.value;
    removeAllSauces.value = false;
    selectedSauceIds.value = previous.includes(id) ? previous.filter((value) => value !== id)
        : options.value.max_sauces === 1 ? [id] : [...previous, id];
    if (options.value.sauce_mode === 'replace') {
        removedIds.value = removedIds.value.filter((rid) => !defaultSauceIds.value.includes(rid));
        if (selectedSauceIds.value.length === 0) removeAllSauces.value = true;
    }
};

const extraPrice = computed(() => {
    const configuredFree = options.value.free_sauces;
    const includesDefaults = options.value.sauce_mode === 'replace' && defaultSauceIds.value.every((id) => selectedSauceIds.value.includes(id));
    const free = includesDefaults ? Math.max(configuredFree, defaultSauceIds.value.length) : configuredFree;
    const extraSauces = Math.max(0, selectedSauceIds.value.length - free) * options.value.sauce_price;
    const cheddar = extraCheddar.value ? 3 : 0;
    const supTotal = availableSupplements.value
        .filter((s) => selectedSupplementIds.value.includes(s.id))
        .reduce((sum, s) => sum + Number(s.price), 0);
    return extraSauces + cheddar + supTotal;
});

const finalUnitPrice = computed(() => Number(props.product?.price ?? 0) + extraPrice.value);

const confirmSelection = () => {
    if (options.value.paid_sauce_pot && sideSauceId.value === null) return;
    const parts: string[] = [];
    if (sideSauceId.value !== null) {
        parts.push(`SAUCE À PART : ${props.sauces.find((sauce) => sauce.id === sideSauceId.value)?.name ?? ''}`);
    }
    if (withoutSideFries.value) parts.push('SANS FRITES');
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
    }
    if (!removeAllSauces.value) {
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
        side_sauce_id: sideSauceId.value,
        without_side_fries: withoutSideFries.value,
        extra_price: extraPrice.value,
        summary: parts.join(' • '),
    });
};
</script>
