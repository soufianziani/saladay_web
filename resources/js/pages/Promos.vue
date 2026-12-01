<template>
    <PosLayout>
        <div class="mx-auto w-full max-w-6xl p-4 sm:p-6">
            <!-- Header -->
            <div class="mb-6 flex flex-col justify-between gap-3 rounded-2xl border border-gray-100 bg-white p-4 shadow-xs sm:flex-row sm:items-center">
                <div class="flex items-center space-x-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-100 text-green-600">
                        <TicketPercent class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-lg font-extrabold text-gray-900">{{ t('promos.title') }}</h1>
                        <p class="text-xs text-gray-500">{{ t('promos.subtitle') }}</p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="showAddModal = true"
                    class="inline-flex items-center justify-center rounded-xl bg-green-600 px-4 py-2.5 text-sm font-bold text-white shadow-xs transition-colors hover:bg-green-700"
                >
                    <Plus class="mr-1.5 h-4 w-4" />
                    {{ t('promos.addPromo') }}
                </button>
            </div>

            <!-- Promos Grid -->
            <div v-if="promosList.length === 0" class="rounded-2xl border border-gray-100 bg-white py-16 text-center shadow-xs">
                <TicketPercent class="mx-auto mb-3 h-12 w-12 text-gray-300" />
                <p class="text-sm font-semibold text-gray-600">{{ t('promos.empty') }}</p>
                <p class="mt-1 text-xs text-gray-400">{{ t('promos.emptyHint') }}</p>
            </div>

            <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="promo in promosList"
                    :key="promo.id"
                    class="flex flex-col justify-between rounded-2xl border border-gray-100 bg-white p-4 shadow-xs transition-all hover:border-green-200 hover:shadow-md"
                >
                    <div>
                        <div class="mb-2 flex items-start justify-between gap-2">
                            <h3 class="text-base font-extrabold text-gray-900">{{ promo.name }}</h3>
                            <span class="shrink-0 rounded-lg bg-green-50 px-2.5 py-1 text-sm font-extrabold text-green-700">
                                {{ formatPrice(promo.price) }}
                            </span>
                        </div>
                        <p v-if="promo.description" class="text-xs text-gray-500">{{ promo.description }}</p>
                    </div>

                    <div class="mt-4 flex items-center gap-2 border-t border-gray-100 pt-3">
                        <button
                            type="button"
                            @click="printPromoTicket(promo)"
                            class="flex flex-1 items-center justify-center rounded-xl bg-blue-600 px-3 py-2 text-xs font-bold text-white transition-colors hover:bg-blue-700"
                        >
                            <Printer class="mr-1.5 h-3.5 w-3.5" />
                            {{ t('promos.printTicket') }}
                        </button>
                        <button
                            type="button"
                            @click="deletePromo(promo.id)"
                            class="flex h-8 w-8 items-center justify-center rounded-xl border border-red-200 bg-red-50 text-red-600 transition-colors hover:bg-red-100"
                            :title="t('common.delete')"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Promo Modal -->
        <div v-if="showAddModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/40 backdrop-blur-xs" @click="showAddModal = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-gray-900">{{ t('promos.addPromo') }}</h3>
                    <button type="button" @click="showAddModal = false" class="text-gray-400 hover:text-gray-600">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="createPromo" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">{{ t('promos.name') }}</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            :placeholder="t('promos.namePlaceholder')"
                            class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">{{ t('promos.priceLabel') }}</label>
                        <input
                            v-model="form.price"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            placeholder="0.00"
                            class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">{{ t('promos.descriptionLabel') }}</label>
                        <textarea
                            v-model="form.description"
                            rows="2"
                            :placeholder="t('promos.descriptionPlaceholder')"
                            class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:outline-none"
                        ></textarea>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button
                            type="submit"
                            class="flex-1 rounded-xl bg-green-600 py-2.5 text-sm font-bold text-white hover:bg-green-700"
                        >
                            {{ t('common.save') }}
                        </button>
                        <button
                            type="button"
                            @click="showAddModal = false"
                            class="flex-1 rounded-xl border border-gray-200 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            {{ t('common.cancel') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </PosLayout>
</template>

<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import PosLayout from '@/layouts/PosLayout.vue';
import axios from 'axios';
import { Plus, Printer, TicketPercent, Trash2, X } from 'lucide-vue-next';
import { ref } from 'vue';

const { t } = useLocale();

interface Promo {
    id: string;
    name: string;
    price: number;
    description?: string;
}

const props = defineProps<{
    promos: Promo[];
}>();

const promosList = ref<Promo[]>(props.promos || []);
const showAddModal = ref(false);
const form = ref({
    name: '',
    price: '',
    description: '',
});

const formatPrice = (price: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'MAD',
    }).format(price);
};

const createPromo = async () => {
    const res = await axios.post('/promos', {
        name: form.value.name,
        price: Number(form.value.price),
        description: form.value.description,
    });
    if (res.data.success) {
        promosList.value = res.data.promos;
        form.value = { name: '', price: '', description: '' };
        showAddModal.value = false;
    }
};

const deletePromo = async (id: string) => {
    const res = await axios.delete(`/promos/${id}`);
    if (res.data.success) {
        promosList.value = res.data.promos;
    }
};

const printPromoTicket = (promo: Promo) => {
    const now = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');
    const formattedDate = `${pad(now.getDate())}/${pad(now.getMonth() + 1)}/${now.getFullYear()} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;

    axios.post('/customer-order/direct-print', {
        items: [{ name: promo.name, quantity: 1, price: Number(promo.price) }],
        subtotal: Number(promo.price),
        discount: 0,
        total: Number(promo.price),
        amount_received: Number(promo.price),
        change: 0,
        date: formattedDate,
        discount_platform: 'Promo',
    });
};
</script>
