<template>
    <div class="min-h-screen bg-gray-50 text-gray-950 font-sans antialiased selection:bg-indigo-500 selection:text-white pb-20 lg:pb-0">
        <!-- Header -->
        <header class="sticky top-0 z-40 w-full backdrop-blur flex-none border-b border-gray-950/5 bg-white/80 shadow-sm">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-2">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white shadow-sm ring-1 ring-indigo-500/50">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.25v7.5m-16.5-7.5v7.5m16.5-7.5l-8.25-4.5-8.25 4.5m16.5 7.5l-8.25 4.5-8.25-4.5m-16.5-7.5l8.25 4.5 8.25-4.5m-16.5 7.5l8.25 4.5" />
                        </svg>
                    </div>
                    <h1 class="text-lg font-semibold tracking-tight text-gray-950">Stock Order Management</h1>
                </div>
                <div class="flex items-center space-x-3">
                    <Link
                        href="/orders"
                        class="hidden sm:inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm transition-all hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        History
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
                                'inline-flex items-center justify-center rounded-full px-4 py-1.5 text-sm font-medium transition-colors whitespace-nowrap outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2',
                                selectedCategory === null 
                                    ? 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-700/10' 
                                    : 'bg-white text-gray-600 hover:bg-gray-50 ring-1 ring-inset ring-gray-200 shadow-sm'
                            ]"
                        >
                            All Products
                        </button>
                        <button
                            v-for="category in categories"
                            :key="category.id"
                            @click="selectedCategory = category.id"
                            :class="[
                                'inline-flex items-center justify-center rounded-full px-4 py-1.5 text-sm font-medium transition-colors whitespace-nowrap outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2',
                                selectedCategory === category.id 
                                    ? 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-700/10' 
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
                                class="group relative flex cursor-pointer flex-col overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200 transition-all hover:shadow-md hover:ring-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500"
                            >
                                <div class="absolute inset-0 z-0 bg-gradient-to-t from-gray-900/40 to-transparent opacity-0 transition-opacity group-hover:opacity-100"></div>
                                
                                <button
                                    v-if="getProductQuantity(product.id) > 0"
                                    @click.stop="removeFromCart(product)"
                                    class="absolute -top-2 -right-2 z-20 flex h-6 w-6 items-center justify-center rounded-full bg-danger-500 bg-red-600 text-white shadow-sm hover:bg-red-700 transition"
                                >
                                    <X class="h-3 w-3" />
                                </button>
                                
                                <div
                                    v-if="getProductQuantity(product.id) > 0"
                                    class="absolute top-2 left-2 z-10 flex h-6 w-6 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white shadow-sm"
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
                                        
                                        <!-- Keep Quantity Controls Visible -->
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
                            class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2" 
                            :class="saveOrder ? 'bg-indigo-600' : 'bg-gray-200'"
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
                            <span v-if="cart.length > 0" class="inline-flex items-center rounded-md bg-indigo-50 px-2 py-1 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-700/10">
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
                                    <span class="text-sm font-semibold text-gray-900">{{ formatPrice(item.product.price * item.quantity) }}</span>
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
                                        class="text-xs font-medium text-indigo-600 hover:text-indigo-500"
                                    >
                                        {{ customDiscount ? 'Remove' : 'Add' }}
                                    </button>
                                </div>
                                <div v-if="customDiscount" class="relative mt-1 rounded-md shadow-sm">
                                    <input
                                        type="number"
                                        v-model="customDiscountPercentage"
                                        class="block w-full rounded-md border-0 py-1.5 pl-3 pr-10 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6"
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

                            <!-- Quick Amount Input -->
                            <div class="pt-2">
                                <label class="block text-sm font-medium leading-6 text-gray-900">Amount Paid (DH)</label>
                                <div class="relative mt-1 rounded-md shadow-sm">
                                    <input
                                        type="number"
                                        v-model="amountReceived"
                                        class="block w-full rounded-md border-0 py-2 pl-3 pr-10 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 text-lg font-semibold sm:leading-6"
                                        placeholder="0.00"
                                    />
                                </div>
                                <div v-if="change >= 0 && amountReceived > 0" class="mt-2 text-sm text-green-600 flex justify-between font-medium">
                                    <span>Return Change:</span>
                                    <span>{{ formatPrice(change) }}</span>
                                </div>
                                <div v-if="change < 0" class="mt-2 text-sm text-red-500 flex items-center gap-1">
                                    <AlertCircle class="h-4 w-4" />
                                    <span>Insufficient Amount</span>
                                </div>
                            </div>

                            <button
                                @click="showConfirmModal = true"
                                :disabled="!canSubmitOrder"
                                class="mt-4 w-full rounded-lg bg-indigo-600 px-3 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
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
                        class="flex w-full justify-center items-center rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:opacity-50 transition"
                    >
                        <LoaderCircle v-if="processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ processing ? 'Processing...' : 'Confirm' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Ticket / Success Modal -->
        <div v-if="showSuccessModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl ring-1 ring-gray-900/5 transform transition-all text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-100 mb-4">
                    <Check class="h-6 w-6 text-green-600" aria-hidden="true" />
                </div>
                <h3 class="text-lg font-semibold leading-6 text-gray-900 mb-1">Order Successful</h3>
                <p class="text-sm text-gray-500 mb-6">Your order has been recorded successfully.</p>
                
                <!-- Ticket Preview -->
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6 text-left font-mono text-sm shadow-inner overflow-hidden relative">
                    <div class="absolute -left-2 top-0 bottom-0 border-l-[4px] border-dashed border-white"></div>
                    <div class="absolute -right-2 top-0 bottom-0 border-r-[4px] border-dashed border-white"></div>
                    
                    <div class="text-center pb-3 border-b border-dashed border-gray-300 font-semibold mb-3">
                        STOCK RECEIPT
                    </div>
                    <div class="space-y-1 mb-3">
                        <div v-for="item in orderDetails?.orderItems" :key="item.id" class="flex justify-between">
                            <span class="truncate pr-2">{{ item.quantity }}x {{ item.product.name }}</span>
                            <span class="whitespace-nowrap">{{ formatPrice(item.price * item.quantity) }}</span>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-dashed border-gray-300 space-y-1">
                        <div class="flex justify-between font-bold">
                            <span>TOTAL</span>
                            <span>{{ formatPrice(orderDetails?.total) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-500">
                            <span>PAID</span>
                            <span>{{ formatPrice(orderDetails?.mnt_recu) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-500">
                            <span>CHANGE</span>
                            <span>{{ formatPrice(orderDetails?.mnt_rendu) }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-3">
                    <button
                        @click="printReceipt"
                        class="inline-flex w-full justify-center items-center rounded-lg bg-gray-900 px-3 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-gray-700 transition"
                    >
                        <Printer class="mr-2 h-4 w-4" />
                        Print Ticket
                    </button>
                    <button
                        @click="closeSuccessModal"
                        class="inline-flex w-full justify-center items-center rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 transition"
                    >
                        Start New Order
                    </button>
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
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import { AlertCircle, Check, LoaderCircle, Minus, Plus, Printer, X, ShoppingCart, FileText, Image } from 'lucide-vue-next';
import { computed, ref } from 'vue';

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
const amountReceived = ref<number>(0);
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

const change = computed(() => {
    return amountReceived.value - total.value;
});

const canSubmitOrder = computed(() => {
    return cart.value.length > 0 && amountReceived.value >= total.value;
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
    const item = cart.value.find(i => i.product.id === productId);
    return item ? item.quantity : 0;
};

const addToCart = (product: Product) => {
    const existingItem = cart.value.find(item => item.product.id === product.id);
    if (existingItem) {
        existingItem.quantity++;
    } else {
        cart.value.push({
            product: product,
            quantity: 1
        });
    }
    
    if (amountReceived.value < total.value) {
        amountReceived.value = total.value;
    }
};

const removeFromCart = (product: Product) => {
    cart.value = cart.value.filter(item => item.product.id !== product.id);
};

const incrementProductQuantity = (product: Product) => {
    const item = cart.value.find(i => i.product.id === product.id);
    if (item) {
        item.quantity++;
    }
};

const decrementProductQuantity = (product: Product) => {
    const item = cart.value.find(i => i.product.id === product.id);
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
            mnt_recu: amountReceived.value,
            discount: discountAmount.value,
            save_order: saveOrder.value
        });

        if (response.data.success) {
            orderDetails.value = response.data.order;
            showConfirmModal.value = false;
            showSuccessModal.value = true;
            
            // clear form silently
            cart.value = [];
            amountReceived.value = 0;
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
                    items: orderDetails.value.orderItems.map(item => ({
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
                console.log('Printing Receipt:', response.data.receipt);
                alert('Sent to physical printer successfully!');
            }
        }
    } catch (error: any) {
        showError('Could not fetch receipt details for printing');
    }
};
</script>
