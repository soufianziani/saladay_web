<template>
    <div class="min-h-screen bg-[#f6f8f6] text-gray-900">
        <!-- Top Header -->
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white px-4 py-3 shadow-xs sm:px-6">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <Link
                        href="/customer-order"
                        class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-gray-700 hover:bg-gray-50"
                    >
                        <ArrowLeft class="mr-1.5 h-4 w-4" />
                        POS
                    </Link>
                    <div>
                        <h1 class="text-lg font-extrabold text-gray-900">Gestion du Stock (Admin)</h1>
                        <p class="text-xs text-gray-500">Unités autorisées : KG, L, PCS uniquement</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-800">
                        {{ configuredCount }} / {{ ingredientsList.length }} CONFIGURÉ(S)
                    </span>
                    <span
                        v-if="alertsList.length > 0"
                        class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700"
                    >
                        {{ alertsList.length }} Alerte(s)
                    </span>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
            <!-- Admin-Only Alerts -->
            <div v-if="alertsList.length > 0" class="rounded-2xl border border-red-200 bg-red-50 p-4">
                <div class="mb-2 flex items-center gap-2 text-sm font-extrabold text-red-800">
                    <AlertTriangle class="h-4 w-4" />
                    Alertes Stock Bas / Négatif (Admin uniquement)
                </div>
                <div class="flex flex-wrap gap-2">
                    <span
                        v-for="al in alertsList"
                        :key="al.id"
                        :class="[
                            'rounded-xl px-3 py-1.5 text-xs font-bold',
                            al.is_negative ? 'bg-red-600 text-white' : 'bg-amber-100 text-amber-900',
                        ]"
                    >
                        {{ al.name }} : {{ Number(al.current_quantity).toFixed(3) }} {{ al.unit }}
                    </span>
                </div>
            </div>

            <!-- Search & Category Filters -->
            <div class="rounded-2xl border border-gray-100 bg-white p-4 shadow-xs space-y-3">
                <div class="relative">
                    <Search class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Rechercher un ingrédient..."
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 py-2.5 pr-4 pl-9 text-sm focus:border-green-500 focus:bg-white focus:outline-none"
                    />
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="cat in categories"
                        :key="cat"
                        type="button"
                        @click="selectedCategory = cat"
                        :class="[
                            'rounded-xl px-3 py-1.5 text-xs font-bold transition-colors',
                            selectedCategory === cat
                                ? 'bg-green-600 text-white'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                        ]"
                    >
                        {{ cat }}
                    </button>
                </div>
            </div>

            <!-- Ingredients List -->
            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-left text-sm">
                        <thead class="bg-gray-50 text-xs font-extrabold text-gray-600 uppercase">
                            <tr>
                                <th class="px-4 py-3">Ingrédient</th>
                                <th class="px-4 py-3">Catégorie</th>
                                <th class="px-4 py-3">Unité</th>
                                <th class="px-4 py-3">Statut</th>
                                <th class="px-4 py-3">Stock Actuel</th>
                                <th class="px-4 py-3">Quantité Disponible</th>
                                <th class="px-4 py-3">Seuil Alerte</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="ing in filteredIngredients" :key="ing.id" class="hover:bg-gray-50/70">
                                <td class="px-4 py-3 font-bold text-gray-900">{{ ing.name }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600">{{ ing.category }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-extrabold text-gray-800">
                                        {{ ing.unit }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        :class="[
                                            'rounded-full px-2.5 py-1 text-[11px] font-extrabold',
                                            ing.is_configured
                                                ? 'bg-green-100 text-green-800'
                                                : 'bg-gray-100 text-gray-600',
                                        ]"
                                    >
                                        {{ ing.status_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-bold">
                                    <span
                                        v-if="ing.is_configured"
                                        :class="[
                                            ing.is_negative
                                                ? 'text-red-600'
                                                : ing.is_low_stock
                                                  ? 'text-amber-600'
                                                  : 'text-green-700',
                                        ]"
                                    >
                                        {{ Number(ing.current_quantity).toFixed(ing.unit === 'PCS' ? 0 : 3) }} {{ ing.unit }}
                                    </span>
                                    <span v-else class="text-xs text-gray-400">—</span>
                                </td>
                                <td class="px-4 py-3">
                                    <input
                                        v-model="drafts[ing.id].initial_quantity"
                                        type="number"
                                        step="0.001"
                                        min="0"
                                        placeholder="0.000"
                                        class="w-28 rounded-xl border border-gray-200 px-3 py-2 text-sm font-semibold focus:border-green-500 focus:outline-none"
                                    />
                                </td>
                                <td class="px-4 py-3">
                                    <input
                                        v-model="drafts[ing.id].alert_threshold"
                                        type="number"
                                        step="0.001"
                                        min="0"
                                        placeholder="0.000"
                                        class="w-24 rounded-xl border border-gray-200 px-3 py-2 text-sm focus:border-green-500 focus:outline-none"
                                    />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        :disabled="savingId === ing.id"
                                        @click="saveIngredient(ing)"
                                        class="inline-flex items-center rounded-xl bg-green-600 px-4 py-2 text-xs font-bold text-white hover:bg-green-700 disabled:opacity-50"
                                    >
                                        <Save class="mr-1.5 h-3.5 w-3.5" />
                                        {{ savingId === ing.id ? '...' : 'Enregistrer' }}
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Movement History -->
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs">
                <h2 class="mb-3 text-sm font-extrabold text-gray-900">Historique récent des mouvements</h2>
                <div v-if="movementsList.length === 0" class="py-4 text-center text-xs text-gray-500">
                    Aucun mouvement enregistré.
                </div>
                <div v-else class="max-h-72 overflow-y-auto divide-y divide-gray-100 text-xs">
                    <div v-for="m in movementsList" :key="m.id" class="flex items-center justify-between py-2">
                        <div>
                            <span class="font-bold text-gray-900">{{ m.ingredient?.name }}</span>
                            <span class="ml-2 rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-bold uppercase">{{ m.movement_type }}</span>
                            <span v-if="m.reference_type" class="ml-2 text-gray-500">{{ m.reference_type }} #{{ m.reference_id }}</span>
                        </div>
                        <div class="flex items-center gap-4">
                            <span :class="Number(m.quantity_delta) < 0 ? 'font-bold text-red-600' : 'font-bold text-green-700'">
                                {{ Number(m.quantity_delta) > 0 ? '+' : '' }}{{ Number(m.quantity_delta).toFixed(3) }} {{ m.ingredient?.unit }}
                            </span>
                            <span class="text-gray-500">Solde: {{ Number(m.balance_after).toFixed(3) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import { AlertTriangle, ArrowLeft, Save, Search } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

const props = defineProps<{
    ingredients: any[];
    alerts: any[];
    movements: any[];
}>();

const ingredientsList = ref<any[]>(props.ingredients ?? []);
const alertsList = ref<any[]>(props.alerts ?? []);
const movementsList = ref<any[]>(props.movements ?? []);
const searchQuery = ref('');
const selectedCategory = ref('Tous');
const savingId = ref<number | null>(null);

const categories = [
    'Tous',
    'Viandes',
    'Poulet et produits panés',
    'Légumes',
    'Fromages',
    'Sauces',
    'Pain',
    'Frites et pommes de terre',
    'Fruits',
    'Produits laitiers',
    'Boissons',
    'Emballages',
    'Autres ingrédients',
];

const drafts = reactive<Record<number, { initial_quantity: string; alert_threshold: string }>>({});
for (const ing of ingredientsList.value) {
    drafts[ing.id] = {
        initial_quantity: ing.current_quantity !== null && ing.current_quantity !== undefined ? String(ing.current_quantity) : '',
        alert_threshold: ing.alert_threshold !== null && ing.alert_threshold !== undefined ? String(ing.alert_threshold) : '0',
    };
}

const configuredCount = computed(() => ingredientsList.value.filter((i) => i.is_configured).length);

const filteredIngredients = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return ingredientsList.value.filter((ing) => {
        if (selectedCategory.value !== 'Tous' && ing.category !== selectedCategory.value) return false;
        if (q && !String(ing.name).toLowerCase().includes(q)) return false;
        return true;
    });
});

const refreshStock = async () => {
    const res = await axios.get('/stock-management', { headers: { Accept: 'application/json' } });
    if (res.data?.success) {
        ingredientsList.value = res.data.ingredients;
        alertsList.value = res.data.alerts;
        movementsList.value = res.data.movements;
    }
};

const saveIngredient = async (ing: any) => {
    const rawQty = drafts[ing.id]?.initial_quantity;
    if (rawQty === '' || rawQty === null || rawQty === undefined) {
        alert('Veuillez saisir une quantité disponible (0 ou plus).');
        return;
    }
    savingId.value = ing.id;
    try {
        await axios.post(`/stock-management/ingredients/${ing.id}/initialize`, {
            initial_quantity: Number(rawQty),
            alert_threshold: Number(drafts[ing.id]?.alert_threshold || 0),
        });
        await refreshStock();
    } catch (e: any) {
        alert(e.response?.data?.message || 'Erreur lors de la sauvegarde.');
    } finally {
        savingId.value = null;
    }
};
</script>
