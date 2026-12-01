<template>
    <PosLayout>
    <div class="min-h-full bg-gray-50">
        <!-- Header -->
        <header class="bg-white shadow-sm">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <h1 class="text-2xl font-semibold text-gray-900">{{ t('invoice.title') }}</h1>
                <Link
                    href="/customer-order"
                    class="flex items-center rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none"
                >
                    <ArrowLeft class="mr-2 h-5 w-5" />
                    {{ t('invoice.backToOrders') }}
                </Link>
            </div>
        </header>

        <main class="mx-auto px-4 py-6 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Invoice Form Section -->
                <div class="space-y-6 lg:col-span-2">
                    <!-- Customer Information -->
                    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                        <h2 class="mb-4 text-lg font-medium text-gray-900">{{ t('invoice.customerInfo') }}</h2>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">{{ t('invoice.customerName') }}</label>
                                <input
                                    v-model="customerName"
                                    type="text"
                                    class="block w-full rounded-lg border-gray-300 bg-white py-2.5 text-sm text-gray-900 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    :placeholder="t('invoice.customerNamePlaceholder')"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">{{ t('invoice.invoiceDate') }}</label>
                                <input
                                    v-model="invoiceDate"
                                    type="date"
                                    class="block w-full rounded-lg border-gray-300 bg-white py-2.5 text-sm text-gray-900 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">{{ t('invoice.invoiceTime') }}</label>
                                <input
                                    v-model="invoiceTime"
                                    type="time"
                                    class="block w-full rounded-lg border-gray-300 bg-white py-2.5 text-sm text-gray-900 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Product Management -->
                    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-lg font-medium text-gray-900">{{ t('invoice.products') }}</h2>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="showMenuPicker = true"
                                    class="flex items-center rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none"
                                >
                                    <Plus class="mr-2 h-4 w-4" />
                                    {{ t('invoice.addProduct') }}
                                </button>
                                <button
                                    type="button"
                                    @click="addManualProduct"
                                    class="flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none"
                                >
                                    <Plus class="mr-1.5 h-4 w-4" />
                                    {{ t('invoice.addManualProduct') }}
                                </button>
                            </div>
                        </div>

                        <div v-if="products.length === 0" class="py-8 text-center">
                            <Package class="mx-auto mb-4 h-12 w-12 text-gray-400" />
                            <p class="text-gray-600">{{ t('invoice.noProducts') }}</p>
                            <p class="text-sm text-gray-500">{{ t('invoice.noProductsHint') }}</p>
                        </div>

                        <div v-else class="space-y-4">
                            <div
                                v-for="(product, index) in products"
                                :key="index"
                                class="flex items-center space-x-4 rounded-lg border border-gray-200 p-4"
                            >
                                <div class="grid flex-1 grid-cols-1 gap-4 sm:grid-cols-4">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-700">{{ t('invoice.productName') }}</label>
                                        <input
                                            v-model="product.name"
                                            type="text"
                                            :readonly="!product.is_manual"
                                            class="block w-full rounded-lg border-gray-300 bg-white py-2 text-sm text-gray-900 read-only:bg-gray-50 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                            :placeholder="t('invoice.productNamePlaceholder')"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-700">{{ t('invoice.quantity') }}</label>
                                        <input
                                            v-model.number="product.quantity"
                                            type="number"
                                            min="1"
                                            class="block w-full rounded-lg border-gray-300 bg-white py-2 text-sm text-gray-900 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                            placeholder="1"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-700">{{ t('invoice.priceDh') }}</label>
                                        <input
                                            v-model.number="product.price"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            class="block w-full rounded-lg border-gray-300 bg-white py-2 text-sm text-gray-900 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                            placeholder="0.00"
                                        />
                                    </div>
                                    <div class="flex items-end">
                                        <button
                                            type="button"
                                            @click="removeProduct(index)"
                                            class="flex items-center justify-center rounded-lg bg-red-100 p-2 text-red-600 hover:bg-red-200 focus:ring-2 focus:ring-red-500 focus:ring-offset-2 focus:outline-none"
                                            :aria-label="t('common.delete')"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Invoice Summary -->
                <div class="sticky top-6">
                    <div class="rounded-xl border border-gray-200 bg-white p-6 text-gray-900 shadow-sm">
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="flex items-center text-xl font-semibold">
                                <FileText class="mr-2 h-5 w-5 text-gray-500" />
                                {{ t('invoice.summary') }}
                            </h2>
                        </div>

                        <div class="space-y-4">
                            <!-- Invoice Items -->
                            <div v-if="products.length > 0" class="space-y-2">
                                <h3 class="text-sm font-medium text-gray-700">{{ t('invoice.items') }}</h3>
                                <div class="max-h-64 overflow-y-auto">
                                    <div v-for="(product, index) in products" :key="index" class="flex items-center justify-between border-b border-gray-200 py-2">
                                        <div class="text-sm text-gray-700">
                                            <div class="font-medium">{{ product.name }}</div>
                                            <div class="text-xs text-gray-600">{{ product.quantity }} × {{ formatPrice(product.price) }}</div>
                                        </div>
                                        <span class="text-sm font-medium text-gray-900">{{ formatPrice(product.price * product.quantity) }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Total Display -->
                            <div class="flex items-center justify-between rounded-lg bg-gray-50 p-3">
                                <span class="text-lg font-semibold text-gray-700">{{ t('common.total') }}</span>
                                <span class="text-xl font-bold text-green-600">{{ formatPrice(total) }}</span>
                            </div>

                            <!-- Generate & Direct Print Button -->
                            <button
                                type="button"
                                @click="generateAndPrintInvoice"
                                :disabled="!canGenerateInvoice || submitting"
                                :class="[
                                    'flex w-full items-center justify-center rounded-lg px-4 py-3 text-sm font-semibold text-white transition-colors focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none',
                                    canGenerateInvoice && !submitting
                                        ? 'bg-gradient-to-r from-green-500 to-green-600 shadow-sm hover:from-green-600 hover:to-green-700'
                                        : 'cursor-not-allowed bg-gray-300',
                                ]"
                            >
                                <Printer class="mr-2 h-4 w-4" />
                                {{ submitting ? t('pos.processing') : t('invoice.generateAndPrint') }}
                            </button>

                            <!-- Controlled Reprint (after creation) -->
                            <button
                                v-if="lastSavedInvoiceId !== null"
                                type="button"
                                @click="reprintLastInvoice"
                                :disabled="submitting"
                                class="flex w-full items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-100"
                            >
                                <Printer class="mr-2 h-4 w-4" />
                                {{ t('invoice.reprint') }} (#FP-{{ lastSavedInvoiceId }})
                            </button>

                            <!-- Clear All Button -->
                            <button
                                type="button"
                                @click="clearAll"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 focus:outline-none"
                            >
                                {{ t('invoice.clearAll') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Menu Picker Modal -->
        <MenuProductPickerModal
            :open="showMenuPicker"
            :categories="categories"
            @close="showMenuPicker = false"
            @select="onSelectMenuProduct"
        />

        <!-- Success Alert -->
        <div v-if="successMessage" class="fixed right-4 bottom-4 z-40 rounded-md border-l-4 border-green-500 bg-green-50 p-4 shadow-md">
            <div class="flex items-center">
                <CheckCircle2 class="h-5 w-5 text-green-600" />
                <p class="ml-3 text-sm font-medium text-green-800">{{ successMessage }}</p>
                <button type="button" @click="successMessage = ''" class="ml-4 text-green-500 hover:text-green-700">
                    <X class="h-4 w-4" />
                </button>
            </div>
        </div>

        <!-- Error Alert -->
        <div v-if="errorMessage" class="fixed right-4 bottom-4 z-40 rounded-md border-l-4 border-red-400 bg-red-50 p-4 shadow-md">
            <div class="flex">
                <div class="flex-shrink-0">
                    <AlertCircle class="h-5 w-5 text-red-400" />
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-700">{{ errorMessage }}</p>
                </div>
                <div class="ml-auto pl-3">
                    <button type="button" @click="errorMessage = ''" class="text-red-400 hover:text-red-500">
                        <X class="h-5 w-5" />
                    </button>
                </div>
            </div>
        </div>
    </div>
    </PosLayout>
</template>

<script setup lang="ts">
import MenuProductPickerModal, { type MenuCategory, type MenuProduct } from '@/components/MenuProductPickerModal.vue';
import { useLocale } from '@/composables/useLocale';
import PosLayout from '@/layouts/PosLayout.vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import { AlertCircle, ArrowLeft, CheckCircle2, FileText, Package, Plus, Printer, Trash2, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        categories?: MenuCategory[];
        defaultDate?: string;
        defaultTime?: string;
    }>(),
    {
        categories: () => [],
        defaultDate: () => new Date().toISOString().split('T')[0],
        defaultTime: () => {
            const now = new Date();
            return `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
        },
    }
);

const { t } = useLocale();

interface InvoiceLine {
    product_id: number | null;
    name: string;
    quantity: number;
    price: number;
    is_manual: boolean;
}

const customerName = ref<string>('');
const invoiceDate = ref<string>(props.defaultDate);
const invoiceTime = ref<string>(props.defaultTime);
const products = ref<InvoiceLine[]>([]);
const showMenuPicker = ref<boolean>(false);
const submitting = ref<boolean>(false);
const lastSavedInvoiceId = ref<number | null>(null);
const pendingClientRequestId = ref<string | null>(null);
const errorMessage = ref<string>('');
const successMessage = ref<string>('');

const generateClientRequestId = (): string => {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }
    return `fp_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
};

const total = computed(() => {
    return products.value.reduce((sum, item) => sum + item.price * item.quantity, 0);
});

const canGenerateInvoice = computed(() => {
    return (
        customerName.value.trim() !== '' &&
        products.value.length > 0 &&
        products.value.every((p) => p.name.trim() !== '' && p.quantity > 0 && p.price >= 0)
    );
});

const onSelectMenuProduct = (product: MenuProduct) => {
    const existing = products.value.find((p) => p.product_id === product.id && !p.is_manual);
    if (existing) {
        existing.quantity++;
    } else {
        products.value.push({
            product_id: product.id,
            name: product.affichage_name || product.name,
            quantity: 1,
            price: Number(product.price),
            is_manual: false,
        });
    }
    showMenuPicker.value = false;
};

const addManualProduct = () => {
    products.value.push({
        product_id: null,
        name: '',
        quantity: 1,
        price: 0,
        is_manual: true,
    });
};

const removeProduct = (index: number) => {
    products.value.splice(index, 1);
};

const clearAll = () => {
    customerName.value = '';
    invoiceDate.value = props.defaultDate;
    invoiceTime.value = props.defaultTime;
    products.value = [];
    lastSavedInvoiceId.value = null;
    pendingClientRequestId.value = null;
};

const showError = (msg: string) => {
    errorMessage.value = msg;
    setTimeout(() => {
        errorMessage.value = '';
    }, 5000);
};

const showSuccess = (msg: string) => {
    successMessage.value = msg;
    setTimeout(() => {
        successMessage.value = '';
    }, 4000);
};

const formatPrice = (price: number) => {
    return `${price.toFixed(2)} MAD`;
};

const generateAndPrintInvoice = async () => {
    if (!canGenerateInvoice.value || submitting.value) {
        if (!canGenerateInvoice.value) {
            showError(t('invoice.requiredFieldsError'));
        }
        return;
    }

    if (!pendingClientRequestId.value) {
        pendingClientRequestId.value = generateClientRequestId();
    }

    submitting.value = true;
    try {
        const res = await axios.post('/personal-invoice', {
            customer_name: customerName.value.trim(),
            invoice_date: invoiceDate.value,
            invoice_time: invoiceTime.value,
            client_request_id: pendingClientRequestId.value,
            print: true,
            items: products.value,
        });

        if (res.data?.success) {
            lastSavedInvoiceId.value = res.data.invoice?.id ?? null;
            pendingClientRequestId.value = null;
            showSuccess(res.data.printed ? t('invoice.savedAndPrinted') : t('invoice.savedPreview'));
        }
    } catch (err: any) {
        showError(err.response?.data?.message || t('invoice.requiredFieldsError'));
    } finally {
        submitting.value = false;
    }
};

const reprintLastInvoice = async () => {
    if (lastSavedInvoiceId.value === null || submitting.value) return;
    submitting.value = true;
    try {
        const res = await axios.post(`/personal-invoice/${lastSavedInvoiceId.value}/reprint`);
        if (res.data?.success) {
            showSuccess(t('invoice.savedAndPrinted'));
        }
    } catch (err: any) {
        showError(err.response?.data?.message || t('invoice.requiredFieldsError'));
    } finally {
        submitting.value = false;
    }
};
</script>
