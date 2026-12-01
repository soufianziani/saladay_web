<template>
    <PosLayout>
        <div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-white p-4 shadow-xs">
                <div class="flex items-center space-x-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-100 text-green-600">
                        <Gift class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-lg font-extrabold text-gray-900">{{ t('complimentary.title') }}</h1>
                        <p class="text-xs text-gray-500">{{ t('complimentary.freeBadge') }}</p>
                    </div>
                </div>
                <button
                    v-if="canManageHistory"
                    type="button"
                    @click="loadZReport"
                    class="inline-flex items-center rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100"
                >
                    <FileText class="mr-1.5 h-4 w-4 text-green-600" />
                    {{ t('complimentary.zReportPreview') }}
                </button>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Left: Form & Menu Picker -->
                <div class="space-y-5 lg:col-span-2">
                    <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs">
                        <!-- Meal Type Selector -->
                        <div class="mb-4 grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                @click="mealType = 'personnel'"
                                :class="[
                                    'rounded-xl border py-3 text-sm font-extrabold transition-all',
                                    mealType === 'personnel'
                                        ? 'border-green-600 bg-green-600 text-white shadow-xs'
                                        : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100',
                                ]"
                            >
                                {{ t('complimentary.typePersonnel') }}
                            </button>
                            <button
                                type="button"
                                @click="mealType = 'family'"
                                :class="[
                                    'rounded-xl border py-3 text-sm font-extrabold transition-all',
                                    mealType === 'family'
                                        ? 'border-amber-500 bg-amber-500 text-white shadow-xs'
                                        : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100',
                                ]"
                            >
                                {{ t('complimentary.typeFamily') }}
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-gray-700">{{ t('complimentary.beneficiary') }}</label>
                                <input
                                    v-model="beneficiaryName"
                                    type="text"
                                    :placeholder="t('complimentary.beneficiaryPlaceholder')"
                                    class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-gray-700">{{ t('auth.activeCashier') }}</label>
                                <input
                                    :value="authUser?.name ?? '—'"
                                    type="text"
                                    readonly
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm font-bold text-gray-700"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-gray-700">{{ t('complimentary.mealDate') }}</label>
                                <input
                                    v-model="mealDate"
                                    type="date"
                                    @input="dateTimeManuallyEdited = true"
                                    class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-gray-700">{{ t('complimentary.mealTime') }}</label>
                                <input
                                    v-model="mealTime"
                                    type="time"
                                    @input="dateTimeManuallyEdited = true"
                                    class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:outline-none"
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">{{ t('complimentary.notes') }}</label>
                                <input
                                    v-model="notes"
                                    type="text"
                                    :placeholder="t('complimentary.notesPlaceholder')"
                                    class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Products Selection -->
                    <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs">
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="text-sm font-extrabold text-gray-900">{{ t('invoice.products') }}</h2>
                            <button
                                type="button"
                                @click="showMenuPicker = true"
                                class="inline-flex items-center rounded-xl bg-green-600 px-4 py-2 text-xs font-bold text-white hover:bg-green-700"
                            >
                                <Plus class="mr-1.5 h-4 w-4" />
                                {{ t('invoice.addProduct') }}
                            </button>
                        </div>

                        <div v-if="items.length === 0" class="py-8 text-center text-xs text-gray-500">
                            {{ t('invoice.noProducts') }}
                        </div>

                        <div v-else class="space-y-2.5">
                            <div
                                v-for="(item, idx) in items"
                                :key="item.product_id"
                                class="flex items-center justify-between gap-3 rounded-xl border border-gray-100 bg-gray-50/70 p-3"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold text-gray-900">{{ item.name }}</p>
                                    <p v-if="item.summary" class="mt-0.5 text-[11px] font-semibold text-amber-700">{{ item.summary }}</p>
                                    <input
                                        v-model="item.variant_notes"
                                        type="text"
                                        :placeholder="t('complimentary.notesPlaceholder')"
                                        class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-xs text-gray-700"
                                    />
                                </div>
                                <div class="flex items-center space-x-2">
                                    <button
                                        v-if="(item.product?.recipes?.length ?? 0) > 0"
                                        type="button"
                                        @click="openCustomizeMealItem(item)"
                                        :class="[
                                            'rounded-lg border p-1.5 transition-colors',
                                            item.summary
                                                ? 'border-amber-400 bg-amber-50 text-amber-700'
                                                : 'border-green-200 bg-green-50 text-green-700 hover:bg-green-100',
                                        ]"
                                        title="Personnaliser"
                                    >
                                        <SlidersHorizontal class="h-4 w-4" />
                                    </button>
                                    <input
                                        v-model.number="item.quantity"
                                        type="number"
                                        min="1"
                                        class="w-16 rounded-lg border border-gray-200 bg-white px-2 py-1 text-center text-xs font-bold"
                                    />
                                    <button
                                        type="button"
                                        @click="items.splice(idx, 1)"
                                        class="rounded-lg bg-red-50 p-1.5 text-red-600 hover:bg-red-100"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Summary & ONLY ONE Ticket Preview (BON DE CUISINE) -->
                <div class="space-y-4">
                    <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs">
                        <div class="mb-3 rounded-xl bg-amber-50 px-3 py-2 text-center text-xs font-extrabold text-amber-800">
                            {{ t('complimentary.freeBadge') }}
                        </div>

                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between rounded-lg bg-green-50 p-2.5 font-extrabold text-green-700">
                                <span>{{ t('complimentary.collectedZero') }}</span>
                            </div>
                        </div>

                        <button
                            type="button"
                            :disabled="!canSubmit || submitting"
                            @click="submitMeal"
                            :class="[
                                'mt-4 flex w-full items-center justify-center rounded-xl py-3 text-sm font-bold text-white transition-colors',
                                canSubmit && !submitting ? 'bg-green-600 hover:bg-green-700' : 'cursor-not-allowed bg-gray-300',
                            ]"
                        >
                            <Printer class="mr-2 h-4 w-4" />
                            {{ submitting ? t('pos.processing') : t('complimentary.submitButton') }}
                        </button>
                    </div>

                    <!-- ONLY ONE Ticket Preview: BON DE CUISINE (FR) -->
                    <div v-if="previewKitchenText" class="rounded-2xl border border-green-200 bg-white p-4 shadow-xs">
                        <div class="mb-2 flex items-center justify-between">
                            <h3 class="text-xs font-extrabold text-green-800 uppercase">
                                {{ t('complimentary.kitchenPreview') }} (Dernier ticket confirmé)
                            </h3>
                            <button
                                type="button"
                                @click="previewKitchenText = ''"
                                class="rounded-lg px-2 py-0.5 text-[11px] font-bold text-gray-500 hover:bg-gray-100"
                            >
                                Fermer
                            </button>
                        </div>
                        <pre class="overflow-x-auto rounded-xl bg-gray-50 p-3 font-mono text-[11px] leading-relaxed text-gray-800">{{ previewKitchenText }}</pre>
                    </div>
                </div>
            </div>

            <!-- Admin-Only Recent History -->
            <div v-if="canManageHistory" class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs">
                <h2 class="mb-3 text-sm font-extrabold text-gray-900">{{ t('complimentary.historyTitle') }}</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-3 py-2 text-left font-bold">Ticket</th>
                                <th class="px-3 py-2 text-left font-bold">{{ t('complimentary.typePersonnel') }} / {{ t('complimentary.typeFamily') }}</th>
                                <th class="px-3 py-2 text-left font-bold">{{ t('auth.activeCashier') }}</th>
                                <th class="px-3 py-2 text-left font-bold">{{ t('complimentary.beneficiary') }}</th>
                                <th class="px-3 py-2 text-left font-bold">{{ t('common.date') }}</th>
                                <th class="px-3 py-2 text-right font-bold">{{ t('complimentary.indicativeValue') }}</th>
                                <th class="px-3 py-2 text-left font-bold">{{ t('common.status') }}</th>
                                <th class="px-3 py-2 text-right font-bold">{{ t('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="m in mealsList" :key="m.id" class="hover:bg-gray-50/70">
                                <td class="px-3 py-2 font-extrabold text-green-700">{{ m.ticket_number || `#${m.id}` }}</td>
                                <td class="px-3 py-2 font-semibold">
                                    {{ m.meal_type === 'family' ? t('complimentary.typeFamily') : t('complimentary.typePersonnel') }}
                                </td>
                                <td class="px-3 py-2">{{ m.cashier?.name || m.approved_by?.name || '—' }}</td>
                                <td class="px-3 py-2">{{ m.beneficiary_name }}</td>
                                <td class="px-3 py-2">{{ m.meal_date }} {{ m.meal_time }}</td>
                                <td class="px-3 py-2 text-right font-bold">{{ Number(m.indicative_total).toFixed(2) }} DH</td>
                                <td class="px-3 py-2">
                                    <span
                                        :class="[
                                            'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                            m.status === 'cancelled' ? 'bg-red-50 text-red-600' : 'bg-green-50 text-green-700',
                                        ]"
                                    >
                                        {{ m.status === 'cancelled' ? t('complimentary.statusCancelled') : t('complimentary.statusApproved') }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <button
                                        type="button"
                                        @click="reprintKitchen(m.id)"
                                        class="inline-flex items-center rounded-lg bg-blue-50 px-2.5 py-1 text-[11px] font-bold text-blue-700 hover:bg-blue-100"
                                    >
                                        <Printer class="mr-1 h-3 w-3" />
                                        {{ t('common.reprint') }}
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Admin-Only Complimentary Analytics -->
        <div v-if="canManageHistory" class="mx-auto mt-6 max-w-6xl rounded-2xl border border-gray-100 bg-white p-5 shadow-xs">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-extrabold text-gray-900">Analytique Repas Offerts (Admin)</h2>
                <button
                    type="button"
                    @click="loadAnalytics"
                    class="rounded-xl bg-green-600 px-4 py-2 text-xs font-bold text-white hover:bg-green-700"
                >
                    Actualiser / Filtrer
                </button>
            </div>
            <div class="mb-4 grid grid-cols-2 gap-2.5 sm:grid-cols-6">
                <input v-model="analyticsFilters.day" type="date" class="rounded-xl border border-gray-200 px-2.5 py-1.5 text-xs" title="Jour" />
                <input v-model="analyticsFilters.month" type="month" class="rounded-xl border border-gray-200 px-2.5 py-1.5 text-xs" title="Mois" />
                <input v-model="analyticsFilters.year" type="number" placeholder="Année" class="rounded-xl border border-gray-200 px-2.5 py-1.5 text-xs" />
                <select v-model="analyticsFilters.meal_type" class="rounded-xl border border-gray-200 px-2.5 py-1.5 text-xs">
                    <option value="">Tous types</option>
                    <option value="personnel">Personnel</option>
                    <option value="family">Famille</option>
                </select>
                <input v-model="analyticsFilters.beneficiary" type="text" placeholder="Bénéficiaire..." class="rounded-xl border border-gray-200 px-2.5 py-1.5 text-xs sm:col-span-2" />
            </div>

            <div v-if="analyticsData" class="space-y-4">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-xl bg-gray-50 p-3">
                        <p class="text-[11px] text-gray-500">Total Actifs</p>
                        <p class="text-base font-extrabold text-gray-900">{{ analyticsData.summary.active_orders_count }} repas</p>
                    </div>
                    <div class="rounded-xl bg-green-50 p-3">
                        <p class="text-[11px] text-green-700">Personnel</p>
                        <p class="text-base font-extrabold text-green-800">{{ analyticsData.summary.personnel_orders_count }} ({{ Number(analyticsData.summary.personnel_indicative_value).toFixed(2) }} DH)</p>
                    </div>
                    <div class="rounded-xl bg-blue-50 p-3">
                        <p class="text-[11px] text-blue-700">Famille</p>
                        <p class="text-base font-extrabold text-blue-800">{{ analyticsData.summary.family_orders_count }} ({{ Number(analyticsData.summary.family_indicative_value).toFixed(2) }} DH)</p>
                    </div>
                    <div class="rounded-xl bg-amber-50 p-3">
                        <p class="text-[11px] text-amber-800">Valeur Indicative</p>
                        <p class="text-base font-extrabold text-amber-900">{{ Number(analyticsData.summary.active_indicative_value).toFixed(2) }} DH</p>
                    </div>
                </div>

                <div v-if="analyticsData.by_beneficiary?.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-xs">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-3 py-2 text-left font-bold">Bénéficiaire</th>
                                <th class="px-3 py-2 text-right font-bold">Repas</th>
                                <th class="px-3 py-2 text-right font-bold">Portions</th>
                                <th class="px-3 py-2 text-right font-bold">Valeur indicative</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="b in analyticsData.by_beneficiary" :key="b.beneficiary">
                                <td class="px-3 py-2 font-bold">{{ b.beneficiary }}</td>
                                <td class="px-3 py-2 text-right">{{ b.orders_count }}</td>
                                <td class="px-3 py-2 text-right">{{ b.portions_count }}</td>
                                <td class="px-3 py-2 text-right font-bold">{{ Number(b.indicative_total).toFixed(2) }} DH</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Menu Picker Modal -->
        <MenuProductPickerModal
            :open="showMenuPicker"
            :categories="categories"
            @close="showMenuPicker = false"
            @select="onSelectProduct"
        />

        <!-- Item Customization Modal -->
        <ItemCustomizationModal
            :open="showCustomizeModal"
            :product="customizingMealItem?.product ?? null"
            :sauces="sauces ?? []"
            :supplements="supplements ?? []"
            :initial-customization="customizingMealItem?.customizations ?? null"
            @close="showCustomizeModal = false"
            @confirm="applyMealCustomization"
        />

        <!-- Z-Report Preview Modal -->
        <div v-if="zReportText" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/45 backdrop-blur-xs" @click="zReportText = ''"></div>
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-gray-900">{{ t('complimentary.zReportPreview') }}</h3>
                    <button type="button" @click="zReportText = ''" class="text-gray-400 hover:text-gray-700">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <pre class="overflow-x-auto rounded-xl bg-gray-50 p-4 font-mono text-xs leading-relaxed text-gray-800">{{ zReportText }}</pre>
            </div>
        </div>
    </PosLayout>
</template>

<script setup lang="ts">
import ItemCustomizationModal from '@/components/ItemCustomizationModal.vue';
import MenuProductPickerModal, { type MenuCategory, type MenuProduct } from '@/components/MenuProductPickerModal.vue';
import { useLocale } from '@/composables/useLocale';
import PosLayout from '@/layouts/PosLayout.vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { FileText, Gift, Plus, Printer, SlidersHorizontal, Trash2, X } from 'lucide-vue-next';
import { computed, onMounted, reactive, ref } from 'vue';

const props = defineProps<{
    categories: MenuCategory[];
    sauces?: { id: number; name: string; slug: string }[];
    supplements?: { id: number; name: string; affichage_name?: string; price: number }[];
    meals: any[];
    canManageHistory: boolean;
    defaultDate: string;
    defaultTime: string;
}>();

const { t } = useLocale();
const page = usePage();
const authUser = computed(() => (page.props.auth as any)?.user ?? null);

const getPcLocalDateTime = () => {
    const now = new Date();
    const yyyy = now.getFullYear();
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const dd = String(now.getDate()).padStart(2, '0');
    const hh = String(now.getHours()).padStart(2, '0');
    const min = String(now.getMinutes()).padStart(2, '0');
    return { date: `${yyyy}-${mm}-${dd}`, time: `${hh}:${min}` };
};

const initialPcClock = getPcLocalDateTime();
const mealType = ref<'personnel' | 'family'>('personnel');
const beneficiaryName = ref('');
const mealDate = ref(initialPcClock.date);
const mealTime = ref(initialPcClock.time);
const dateTimeManuallyEdited = ref(false);
const notes = ref('');
const items = ref<{ product_id: number; name: string; price: number; quantity: number; variant_notes: string; product?: MenuProduct; customizations?: any; summary?: string }[]>([]);
const mealsList = ref<any[]>(props.meals ?? []);
const showMenuPicker = ref(false);
const showCustomizeModal = ref(false);
const customizingMealItem = ref<any | null>(null);
const submitting = ref(false);
const pendingClientRequestId = ref<string | null>(null);
const previewKitchenText = ref('');
const zReportText = ref('');
const analyticsData = ref<any | null>(null);
const analyticsFilters = reactive({
    day: '',
    month: '',
    year: '',
    meal_type: '',
    beneficiary: '',
});

const canSubmit = computed(() => beneficiaryName.value.trim() !== '' && items.value.length > 0);

const onSelectProduct = (product: MenuProduct) => {
    previewKitchenText.value = '';
    const existing = items.value.find((i) => i.product_id === product.id && !i.customizations);
    if (existing) {
        existing.quantity++;
    } else {
        items.value.push({
            product_id: product.id,
            name: product.affichage_name || product.name,
            price: Number(product.price),
            quantity: 1,
            variant_notes: '',
            product,
        });
    }
    showMenuPicker.value = false;
};

const openCustomizeMealItem = (item: any) => {
    customizingMealItem.value = item;
    showCustomizeModal.value = true;
};

const applyMealCustomization = (payload: any) => {
    if (!customizingMealItem.value) return;
    customizingMealItem.value.customizations = {
        removed_ingredient_ids: payload.removed_ingredient_ids,
        remove_all_sauces: payload.remove_all_sauces,
        selected_sauce_ids: payload.selected_sauce_ids,
        extra_cheddar: payload.extra_cheddar,
        supplement_product_ids: payload.supplement_product_ids,
    };
    customizingMealItem.value.summary = payload.summary;
    showCustomizeModal.value = false;
    customizingMealItem.value = null;
};

const submitMeal = async () => {
    if (!canSubmit.value || submitting.value) return;
    if (!pendingClientRequestId.value) {
        pendingClientRequestId.value = `cm_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
    }
    if (!dateTimeManuallyEdited.value) {
        const pcNow = getPcLocalDateTime();
        mealDate.value = pcNow.date;
        mealTime.value = pcNow.time;
    }
    submitting.value = true;
    try {
        const res = await axios.post('/complimentary-meals', {
            meal_type: mealType.value,
            beneficiary_name: beneficiaryName.value.trim(),
            meal_date: mealDate.value,
            meal_time: mealTime.value,
            notes: notes.value || null,
            client_request_id: pendingClientRequestId.value,
            items: items.value.map((i) => ({
                product_id: i.product_id,
                quantity: i.quantity,
                variant_notes: i.variant_notes || null,
                customizations: i.customizations ?? null,
            })),
        });
        if (res.data?.success) {
            if (props.canManageHistory) {
                mealsList.value.unshift(res.data.meal);
            }
            previewKitchenText.value = res.data.kitchen_text || '';
            beneficiaryName.value = '';
            notes.value = '';
            items.value = [];
            pendingClientRequestId.value = null;
            dateTimeManuallyEdited.value = false;
        }
    } finally {
        submitting.value = false;
    }
};

const reprintKitchen = async (id: number) => {
    const res = await axios.post(`/complimentary-meals/${id}/reprint`);
    if (res.data?.success) {
        previewKitchenText.value = res.data.kitchen_text || '';
    }
};

const loadZReport = async () => {
    const res = await axios.get('/z-report', {
        params: { date: mealDate.value },
    });
    if (res.data?.success) {
        zReportText.value = res.data.report?.french_z_section_text || '';
    }
};

const loadAnalytics = async () => {
    if (!props.canManageHistory) return;
    const params: Record<string, string> = {};
    if (analyticsFilters.day) params.day = analyticsFilters.day;
    if (analyticsFilters.month) params.month = analyticsFilters.month;
    if (analyticsFilters.year) params.year = analyticsFilters.year;
    if (analyticsFilters.meal_type) params.meal_type = analyticsFilters.meal_type;
    if (analyticsFilters.beneficiary.trim()) params.beneficiary = analyticsFilters.beneficiary.trim();

    const res = await axios.get('/complimentary-meals/analytics', { params });
    if (res.data?.success) {
        analyticsData.value = res.data;
    }
};

onMounted(() => {
    if (props.canManageHistory) {
        loadAnalytics();
    }
});
</script>
