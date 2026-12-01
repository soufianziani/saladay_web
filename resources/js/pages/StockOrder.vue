<template>
    <PosLayout>
    <div class="min-h-full bg-gray-50 text-gray-950 font-sans antialiased selection:bg-gray-900 selection:text-white pb-20 lg:pb-0">
        <!-- Header -->
        <header class="sticky top-0 z-40 w-full backdrop-blur flex-none border-b border-gray-950/5 bg-white/80 shadow-sm">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-2">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-900 text-white shadow-sm ring-1 ring-gray-900/50">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.25v7.5m-16.5-7.5v7.5m16.5-7.5l-8.25-4.5-8.25 4.5m16.5 7.5l-8.25 4.5-8.25-4.5m-16.5-7.5l8.25 4.5 8.25-4.5m-16.5 7.5l8.25 4.5" />
                        </svg>
                    </div>
                    <h1 class="text-lg font-semibold tracking-tight text-gray-950">{{ t('stock.title') }}</h1>
                </div>
                <div class="flex items-center space-x-3">
                    <Link
                        href="/orders"
                        class="hidden sm:inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm transition-all hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:ring-offset-2"
                    >
                        {{ t('stock.history') }}
                    </Link>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
                
                <!-- Main Content (Products & Categories) -->
                <div class="space-y-6 lg:col-span-8 flex flex-col h-[calc(100vh-8rem)]">
                    
                    <!-- Categories Tabs -->
                    <div class="flex shrink-0 space-x-2 overflow-x-auto pb-2 scrollbar-hide">
                        <button
                            @click="selectedCategory = null"
                            :class="[
                                'inline-flex items-center justify-center rounded-full px-4 py-1.5 text-sm font-medium transition-colors whitespace-nowrap outline-none focus:ring-2 focus:ring-gray-900 focus:ring-offset-2',
                                selectedCategory === null 
                                    ? 'bg-gray-900 text-white ring-1 ring-inset ring-gray-900' 
                                    : 'bg-white text-gray-600 hover:bg-gray-50 ring-1 ring-inset ring-gray-200 shadow-sm'
                            ]"
                        >
                            {{ t('stock.allProducts') }}
                        </button>
                        <button
                            v-for="category in categories"
                            :key="category.id"
                            @click="selectedCategory = category.id"
                            :class="[
                                'inline-flex items-center justify-center rounded-full px-4 py-1.5 text-sm font-medium transition-colors whitespace-nowrap outline-none focus:ring-2 focus:ring-gray-900 focus:ring-offset-2',
                                selectedCategory === category.id 
                                    ? 'bg-gray-900 text-white ring-1 ring-inset ring-gray-900' 
                                    : 'bg-white text-gray-600 hover:bg-gray-50 ring-1 ring-inset ring-gray-200 shadow-sm'
                            ]"
                        >
                            {{ category.name }}
                        </button>
                    </div>

                    <!-- Products Grid -->
                    <div class="flex-1 overflow-y-auto rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5">
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                            <div
                                v-for="product in filteredProducts"
                                :key="product.id"
                                @click="addToCart(product)"
                                class="group relative flex cursor-pointer flex-col overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200 transition-all hover:shadow-md hover:ring-gray-900 focus-within:ring-2 focus-within:ring-gray-900"
                            >
                                <div class="absolute inset-0 z-0 bg-gradient-to-t from-gray-900/40 to-transparent opacity-0 transition-opacity group-hover:opacity-100"></div>
                                
                                <div
                                    v-if="getProductQuantity(product.id) > 0"
                                    class="absolute top-2 left-2 z-10 flex h-6 w-6 items-center justify-center rounded-full bg-gray-900 text-xs font-bold text-white shadow-sm"
                                >
                                    {{ getProductQuantity(product.id) }}
                                </div>

                                <div class="flex aspect-square items-center justify-center bg-gray-50">
                                    <Image v-if="!product.image_url" class="h-10 w-10 text-gray-400 opacity-50" />
                                    <img v-else :src="product.image_url" :alt="product.name" class="h-full w-full object-cover" />
                                </div>
                                <div class="relative z-10 flex flex-1 flex-col justify-between bg-white p-3 border-t border-gray-100">
                                    <h3 class="line-clamp-2 text-sm font-semibold leading-snug text-gray-900">{{ product.name }}</h3>
                                    <div class="mt-2 flex items-center justify-between">
                                        <p class="text-xs font-medium text-gray-500">{{ formatPrice(product.price) }}</p>
                                        
                                        <!-- Quantity Controls -->
                                        <div v-if="getProductQuantity(product.id) > 0" class="flex items-center space-x-1 rounded-md bg-gray-100 p-0.5">
                                            <button @click.stop="decrementProductQuantity(product)" class="rounded p-1 text-gray-600 hover:bg-white hover:shadow-sm transition">
                                                <Minus class="h-3 w-3" />
                                            </button>
                                            <button @click.stop="incrementProductQuantity(product)" class="rounded p-1 text-gray-600 hover:bg-white hover:shadow-sm transition">
                                                <Plus class="h-3 w-3" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cart & Payment Sidebar -->
                <div class="lg:col-span-4 flex flex-col space-y-6">
                    
                    <!-- Mode Toggle -->
                    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium leading-6 text-gray-950">Save To Database</p>
                            <p class="text-xs text-gray-500">{{ saveOrder ? 'Orders will be recorded' : 'Receipt generation only' }}</p>
                        </div>
                        <button 
                            @click="saveOrder = !saveOrder" 
                            type="button" 
                            class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-gray-900 focus:ring-offset-2" 
                            :class="saveOrder ? 'bg-gray-900' : 'bg-gray-200'"
                            role="switch" aria-checked="false"
                        >
                            <span class="pointer-events-none relative inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out" :class="saveOrder ? 'translate-x-5' : 'translate-x-0'"></span>
                        </button>
                    </div>

                    <!-- Cart Content -->
                    <div class="flex-1 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 flex flex-col h-[600px]">
                        <div class="border-b border-gray-100 px-6 py-4 flex items-center justify-between">
                            <h2 class="text-base font-semibold leading-6 text-gray-900 flex items-center gap-2">
                                <FileText class="h-5 w-5 text-gray-400" />
                                Current Order
                            </h2>
                            <span v-if="cart.length > 0" class="inline-flex items-center rounded-md bg-gray-100 px-2 py-1 text-xs font-medium text-gray-800 ring-1 ring-inset ring-gray-500/10">
                                {{ cart.length }} items
                            </span>
                        </div>
                        
                        <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50/50">
                            <div v-if="cart.length === 0" class="flex flex-col items-center justify-center h-full text-center px-4">
                                <div class="rounded-full bg-gray-100 p-3 mb-2">
                                    <ShoppingCart class="h-6 w-6 text-gray-400" />
                                </div>
                                <p class="text-sm font-medium text-gray-900">Your cart is empty</p>
                                <p class="mt-1 text-xs text-gray-500">Select products from the grid to add them to your order.</p>
                            </div>

                            <template v-else>
                                <div v-for="item in cart" :key="item.product.id" class="flex items-center justify-between rounded-lg bg-white p-3 shadow-sm ring-1 ring-gray-200">
                                    <div class="flex-1 pr-3">
                                        <h4 class="text-sm font-medium text-gray-900">{{ item.product.name }}</h4>
                                        <p class="text-xs text-gray-500">{{ formatPrice(item.product.price) }} × {{ item.quantity }}</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="text-sm font-semibold text-gray-900">{{ formatPrice(item.product.price * item.quantity) }}</span>
                                        <button @click="removeFromCart(item.product)" class="rounded-full p-1 text-gray-400 hover:bg-red-50 hover:text-red-500 transition">
                                            <X class="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Summaries -->
                        <div class="border-t border-gray-100 p-6 bg-white space-y-4">
                            <!-- Custom Discount -->
                            <div>
                                <div class="flex items-center justify-between pointer-cursor mb-2">
                                    <label class="text-sm font-medium text-gray-700">Apply Discount %</label>
                                    <button 
                                        @click="customDiscount = !customDiscount"
                                        class="text-xs font-medium text-gray-900 hover:text-gray-700 underline"
                                    >
                                        {{ customDiscount ? 'Remove' : 'Add' }}
                                    </button>
                                </div>
                                <div v-if="customDiscount" class="relative mt-1 rounded-md shadow-sm">
                                    <input
                                        type="number"
                                        v-model="customDiscountPercentage"
                                        class="block w-full rounded-md border-0 py-1.5 pl-3 pr-10 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-gray-900 sm:text-sm sm:leading-6"
                                        min="0" max="100" step="1"
                                    />
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                        <span class="text-gray-500 sm:text-sm">%</span>
                                    </div>
                                </div>
                            </div>

                            <dl class="space-y-2 text-sm text-gray-600">
                                <div class="flex justify-between">
                                    <dt>Subtotal</dt>
                                    <dd class="font-medium text-gray-900">{{ formatPrice(subtotal) }}</dd>
                                </div>
                                <div v-if="customDiscount && discountAmount > 0" class="flex justify-between text-green-600">
                                    <dt>Discount</dt>
                                    <dd class="font-medium">-{{ formatPrice(discountAmount) }}</dd>
                                </div>
                                <div class="flex justify-between border-t border-gray-100 pt-2 text-base font-semibold text-gray-900">
                                    <dt>Total Amount</dt>
                                    <dd>{{ formatPrice(total) }}</dd>
                                </div>
                            </dl>

                            <button
                                @click="showConfirmModal = true"
                                :disabled="!canSubmitOrder"
                                class="mt-4 w-full rounded-lg bg-gray-900 px-3 py-3 text-sm font-semibold text-white shadow-sm hover:bg-gray-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                            >
                                Complete Order
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Modals Backdrop -->
        <div v-if="showConfirmModal || showSuccessModal" class="fixed inset-0 z-50 bg-gray-900/50 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>

        <!-- Confirm Modal -->
        <div v-if="showConfirmModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl ring-1 ring-gray-900/5 overflow-hidden transform transition-all">
                <div class="flex items-center justify-between mb-5 border-b border-gray-100 pb-4">
                    <h3 class="text-lg font-semibold leading-6 text-gray-900">Confirm Order</h3>
                    <button @click="showConfirmModal = false" class="rounded-full p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-500 transition">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                
                <div class="space-y-4">
                    <div class="max-h-48 overflow-y-auto pr-2 space-y-2">
                        <div v-for="item in cart" :key="item.product.id" class="flex justify-between text-sm text-gray-600">
                            <span class="font-medium"><span class="text-gray-400">{{ item.quantity }}x</span> {{ item.product.name }}</span>
                            <span>{{ formatPrice(item.product.price * item.quantity) }}</span>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 pt-4 rounded-lg bg-gray-50 p-4 space-y-2 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal</span>
                            <span>{{ formatPrice(subtotal) }}</span>
                        </div>
                        <div v-if="customDiscount && discountAmount > 0" class="flex justify-between text-green-600 font-medium">
                            <span>Discount</span>
                            <span>-{{ formatPrice(discountAmount) }}</span>
                        </div>
                        <div class="flex justify-between text-base font-bold text-gray-900 pt-2 border-t border-gray-200">
                            <span>Total</span>
                            <span>{{ formatPrice(total) }}</span>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex gap-3">
                    <button
                        @click="submitOrder"
                        :disabled="processing"
                        class="flex w-full justify-center items-center rounded-lg bg-gray-900 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 disabled:opacity-50 transition"
                    >
                        <LoaderCircle v-if="processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ processing ? 'Processing...' : 'Confirm' }}
                    </button>
                </div>
            </div>
        </div>
        <!-- Success Modal -->
        <div v-if="showSuccessModal" class="fixed inset-0 z-50 transition-opacity duration-300 ease-out">
            <!-- Backdrop -->
            <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"></div>
            <!-- Modal Container -->
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div
                    class="w-full max-w-md scale-100 transform rounded-2xl bg-white opacity-100 shadow-[0_0_50px_rgba(0,0,0,0.15)] transition-all duration-300"
                >
                    <div class="relative p-8">
                        <!-- Close button -->
                        <button @click="closeSuccessModal" class="absolute top-4 right-4 text-gray-400 transition-colors hover:text-gray-500">
                            <X class="h-5 w-5" />
                        </button>
                        <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-green-100">
                            <Check class="h-6 w-6 text-green-600" />
                        </div>
                        <h3 class="mb-4 text-center text-lg font-medium text-gray-900">Order Complete!</h3>
                        <div class="mb-4 border-b border-gray-100 pb-4">
                            <h4 class="mb-3 text-sm font-medium text-gray-600">Order Details</h4>
                            <div v-for="item in orderDetails?.orderItems" :key="item.id" class="mb-2 flex justify-between">
                                <div class="-mx-2 flex w-full justify-between rounded-lg p-2 transition-colors hover:bg-gray-50">
                                    <span class="text-sm text-gray-600">{{ item.product.name }} × {{ item.quantity }}</span>
                                    <span class="text-sm font-medium">{{ formatPrice(item.price) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="space-y-3 pt-2">
                            <h4 class="mb-1 text-sm font-medium text-gray-600">Payment Summary</h4>
                            <div class="-mx-2 rounded-lg bg-gray-50 border border-gray-100 p-2">
                                <div class="flex justify-between text-gray-900">
                                    <span class="font-medium">Total</span>
                                    <span class="font-medium">{{ formatPrice(orderDetails?.total) }}</span>
                                </div>
                            </div>
                            <div v-if="(orderDetails?.discount ?? 0) > 0" class="flex justify-between text-green-600">
                                <span class="text-sm">Discount Applied</span>
                                <span class="text-sm font-medium">-{{ formatPrice(orderDetails?.discount) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-600">Amount Received</span>
                                <span class="text-sm font-medium">{{ formatPrice(orderDetails?.mnt_recu) }}</span>
                            </div>
                            <div class="flex justify-between text-gray-500">
                                <span class="text-sm">Change</span>
                                <span class="text-sm font-medium">{{ formatPrice(orderDetails?.mnt_rendu) }}</span>
                            </div>
                        </div>
                        <button
                            @click="printReceipt"
                            class="mt-6 mb-3 w-full rounded-xl bg-gray-900 px-6 py-3 font-medium text-white shadow-sm transition-colors duration-200 hover:bg-gray-800"
                        >
                            <span class="flex items-center justify-center">
                                <Printer class="mr-2 h-5 w-5" />
                                Print Receipt
                            </span>
                        </button>
                        <button
                            @click="closeSuccessModal"
                            class="w-full rounded-xl bg-white border border-gray-200 px-6 py-3 font-medium text-gray-700 shadow-sm transition-colors duration-200 hover:bg-gray-50"
                        >
                            New Order
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Error Notification -->
        <div v-if="errorMessage" class="fixed bottom-4 right-4 z-50">
            <div class="flex items-center gap-3 rounded-xl bg-red-50 p-4 shadow-lg ring-1 ring-red-500/20 max-w-sm">
                <AlertCircle class="h-5 w-5 text-red-500 flex-shrink-0" />
                <p class="text-sm font-medium text-red-800">{{ errorMessage }}</p>
                <button @click="errorMessage = ''" class="ml-auto flex-shrink-0 text-red-500 hover:text-red-600 transition">
                    <X class="h-4 w-4" />
                </button>
            </div>
        </div>
    </div>
    </PosLayout>
</template>

<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import PosLayout from '@/layouts/PosLayout.vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import { AlertCircle, Check, LoaderCircle, Minus, Plus, Printer, X, ShoppingCart, FileText, Image } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const { t } = useLocale();

// Configure axios defaults
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.withCredentials = true;

interface Category {
    id: number;
    name: string;
    products?: Product[];
}

interface Product {
    id: number;
    name: string;
    price: number;
    image_url?: string;
    category?: Category;
}

interface CartItem {
    product: Product;
    quantity: number;
}

interface OrderDetails {
    id: number | string;
    total: number;
    mnt_recu: number;
    mnt_rendu: number;
    discount: number;
    orderItems: {
        id: number | string;
        product: Product;
        quantity: number;
        price: number;
        subtotal?: number;
    }[];
}

const props = defineProps<{
    categories: Category[];
}>();

// State
const selectedCategory = ref<number | null>(null);
const cart = ref<CartItem[]>([]);
const showSuccessModal = ref<boolean>(false);
const showConfirmModal = ref<boolean>(false);
const orderDetails = ref<OrderDetails | null>(null);
const processing = ref<boolean>(false);
const errorMessage = ref<string>('');
const saveOrder = ref<boolean>(true);

const customDiscountPercentage = ref(0);
const customDiscount = ref(false);

// Computed
const filteredProducts = computed(() => {
    if (selectedCategory.value === null) {
        return props.categories.flatMap((cat: Category) => cat.products || []);
    }
    const category = props.categories.find((c: Category) => c.id === selectedCategory.value);
    return category?.products || [];
});

const subtotal = computed(() => {
    return cart.value.reduce((sum: number, item: CartItem) => sum + item.product.price * item.quantity, 0);
});

const discountAmount = computed(() => {
    if (customDiscount.value) {
        return (subtotal.value * customDiscountPercentage.value) / 100;
    }
    return 0;
});

const total = computed(() => {
    return subtotal.value - discountAmount.value;
});

const canSubmitOrder = computed(() => {
    return cart.value.length > 0;
});

// Methods
const showError = (message: string) => {
    errorMessage.value = message;
    setTimeout(() => {
        errorMessage.value = '';
    }, 5000);
};

const formatPrice = (price: number | undefined) => {
    if (price === undefined) return '0.00 DH';
    return Number(price).toFixed(2) + ' DH';
};

const getProductQuantity = (productId: number) => {
    const item = cart.value.find((i: CartItem) => i.product.id === productId);
    return item ? item.quantity : 0;
};

const addToCart = (product: Product) => {
    const existingItem = cart.value.find((item: CartItem) => item.product.id === product.id);
    if (existingItem) {
        existingItem.quantity++;
    } else {
        cart.value.push({
            product: product,
            quantity: 1
        });
    }
};

const removeFromCart = (product: Product) => {
    cart.value = cart.value.filter((item: CartItem) => item.product.id !== product.id);
};

const incrementProductQuantity = (product: Product) => {
    const item = cart.value.find((i: CartItem) => i.product.id === product.id);
    if (item) {
        item.quantity++;
    }
};

const decrementProductQuantity = (product: Product) => {
    const item = cart.value.find((i: CartItem) => i.product.id === product.id);
    if (item) {
        if (item.quantity > 1) {
            item.quantity--;
        } else {
            removeFromCart(product);
        }
    }
};

const submitOrder = async () => {
    if (!canSubmitOrder.value) return;
    
    processing.value = true;
    try {
        const response = await axios.post('/stock-order', {
            items: cart.value.map((item: CartItem) => ({
                product_id: item.product.id,
                quantity: item.quantity,
            })),
            mnt_recu: total.value, // Stock orders are exactly matched automatically
            discount: discountAmount.value,
            save_order: saveOrder.value
        });

        if (response.data.success) {
            orderDetails.value = response.data.order;
            showConfirmModal.value = false;
            showSuccessModal.value = true;
            
            // clear form silently
            cart.value = [];
            customDiscount.value = false;
            customDiscountPercentage.value = 0;
        } else {
            showError(response.data.message || 'Error processing order');
        }
    } catch (error: any) {
        showError(error.response?.data?.message || 'Error communicating with server');
    } finally {
        processing.value = false;
    }
};

const closeSuccessModal = () => {
    showSuccessModal.value = false;
    orderDetails.value = null;
};

const printReceipt = async () => {
    if (!orderDetails.value) return;

    try {
        let response;
        if (orderDetails.value.id.toString().startsWith('TEMP_')) {
            response = await axios.post('/stock-order/temporary-receipt', {
                order_data: {
                    items: orderDetails.value.orderItems.map((item: any) => ({
                        product: item.product,
                        quantity: item.quantity,
                        price: item.price
                    })),
                    total: subtotal.value, 
                    discount: orderDetails.value.discount,
                    mnt_recu: orderDetails.value.mnt_recu,
                    mnt_rendu: orderDetails.value.mnt_rendu
                }
            });
        } else {
            response = await axios.get(`/stock-order/receipt/${orderDetails.value.id}`);
        }

        if (response.data.success) {
            if ((window as any).AndroidInterface) {
                (window as any).AndroidInterface.printReceipt(JSON.stringify(response.data.receipt));
            } else {
                const receipt = response.data.receipt;
                const receiptWindow = window.open('', '_blank', 'width=300,height=600');
                if (receiptWindow) {
                    receiptWindow.document.write(`
          <!DOCTYPE html>
          <html>
          <head>
            <title>Receipt ${receipt.order_id}</title>
            <style>
              body {
                font-family: 'Courier New', Courier, monospace;
                width: 300px;
                margin: 0;
                padding: 10px;
                font-size: 14px;
                color: #000;
              }
              .receipt {
                max-width: 100%;
              }
              .header {
                text-align: center;
                margin-bottom: 15px;
              }
              .header h2 {
                margin: 0 0 5px 0;
                font-size: 20px;
              }
              .header p {
                margin: 2px 0;
                font-size: 12px;
              }
              .divider {
                border-top: 1px dashed #000;
                margin: 10px 0;
              }
              .items {
                width: 100%;
              }
              .item-row {
                display: flex;
                justify-content: space-between;
                margin: 2px 0;
              }
              .item-name {
                flex: 2;
                word-break: break-all;
              }
              .item-qty {
                flex: 1;
                text-align: center;
              }
              .item-price {
                flex: 1;
                text-align: right;
              }
              .summary {
                margin: 10px 0;
              }
              .total-row {
                font-weight: bold;
                margin: 5px 0;
              }
              .double-divider {
                border-top: 3px double #000;
                margin: 10px 0;
              }
              @media print {
                body { padding: 0; }
              }
            </style>
          </head>
          <body>
            <div class="receipt">
              <div class="double-divider"></div>

              <div class="header">
                <h2>STOCK RECEIPT</h2>
              </div>

              <div class="divider"></div>

              <div>
                <p>Date: ${new Date(receipt.date).toLocaleDateString('fr-FR', { timeZone: 'Europe/Paris' })} ${new Date(receipt.date).toLocaleTimeString('fr-FR', { timeZone: 'Europe/Paris' })}</p>
                <p>Reçu #: REC-${receipt.order_id}</p>
              </div>

              <div class="divider"></div>

              <div class="items">
                <div class="item-row">
                  <span class="item-name"><strong>Produit</strong></span>
                  <span class="item-qty"><strong>Qnt</strong></span>
                  <span class="item-price"><strong>Prix</strong></span>
                </div>
                <div class="divider"></div>
                ${receipt.items
                    .map(
                        (item: { name: string; quantity: number; price: number }) => 
                  '<div class="item-row">' +
                    '<span class="item-name">' + item.name + '</span>' +
                    '<span class="item-qty">' + item.quantity + '</span>' +
                    '<span class="item-price">' + formatPrice(item.price) + '</span>' +
                  '</div>'
                    )
                    .join('')}
              </div>

              <div class="divider"></div>

              <div class="summary">
                <div class="item-row">
                  <span>Sous-total:</span>
                  <span>${formatPrice(receipt.subtotal)}</span>
                </div>
                ${
                    receipt.discount > 0
                        ? '<div class="item-row"><span>Remise:</span><span>-' + formatPrice(receipt.discount) + '</span></div>'
                        : ''
                }
                <div class="item-row">
                  <span>Mnt reçu:</span>
                  <span>${formatPrice(receipt.amount_received)}</span>
                </div>
                <div class="item-row">
                  <span>Mnt rendue:</span>
                  <span>${formatPrice(receipt.change)}</span>
                </div>
                <div class="item-row total-row">
                  <span>TOTAL:</span>
                  <span>${formatPrice(receipt.total)}</span>
                </div>
              </div>

              <div class="double-divider"></div>

              <div class="footer">
                <p>Recorded</p>
              </div>

              <div class="double-divider"></div>
            </div>
            <script>
              window.onload = function() {
                setTimeout(function() {
                  window.print();
                  setTimeout(function() {
                    window.close();
                  }, 500);
                }, 200);
              }
            <\/script>
          </body>
          </html>
        `);
                    receiptWindow.document.close();
                }
            }
        }
    } catch {
        showError('Could not fetch receipt details for printing');
    }
};
</script>
