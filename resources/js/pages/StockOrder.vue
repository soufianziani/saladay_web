<template>
    <div class="min-h-screen bg-white text-black font-sans">
        <!-- Header -->
        <header class="border-b border-black">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <h1 class="text-2xl font-bold uppercase tracking-widest text-black">Stock Orders</h1>
                <div class="flex items-center space-x-4">
                    <Link
                        href="/personal-invoice"
                        class="text-sm font-bold uppercase tracking-wider text-black hover:underline"
                    >
                        Invoice
                    </Link>
                    <Link
                        href="/orders"
                        class="text-sm font-bold uppercase tracking-wider text-black hover:underline"
                    >
                        History
                    </Link>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
                
                <!-- Products Section -->
                <div class="space-y-8 lg:col-span-2">
                    
                    <!-- Categories -->
                    <div class="border border-black p-6">
                        <h2 class="mb-4 text-sm font-bold uppercase tracking-widest text-black">Categories</h2>
                        <div class="flex flex-wrap gap-2">
                            <button
                                @click="selectedCategory = null"
                                :class="[
                                    'border border-black px-4 py-2 text-xs font-bold uppercase tracking-wider transition-colors',
                                    selectedCategory === null ? 'bg-black text-white' : 'bg-white text-black hover:bg-gray-100',
                                ]"
                            >
                                All
                            </button>
                            <button
                                v-for="category in categories"
                                :key="category.id"
                                @click="selectedCategory = category.id"
                                :class="[
                                    'border border-black px-4 py-2 text-xs font-bold uppercase tracking-wider transition-colors',
                                    selectedCategory === category.id ? 'bg-black text-white' : 'bg-white text-black hover:bg-gray-100',
                                ]"
                            >
                                {{ category.name }}
                            </button>
                        </div>
                    </div>

                    <!-- Products Grid -->
                    <div class="border border-black p-6">
                        <h2 class="mb-4 flex items-center justify-between text-sm font-bold uppercase tracking-widest text-black">
                            <span>Products</span>
                            <span v-if="cart.length > 0" class="bg-black text-white px-2 py-1 text-xs">
                                Cart: {{ cart.length }} items
                            </span>
                        </h2>
                        <div class="grid grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 h-[60vh] overflow-y-auto pr-2">
                            <div
                                v-for="product in filteredProducts"
                                :key="product.id"
                                class="group relative flex flex-col border border-black bg-white transition-all hover:bg-gray-50 hover:-translate-y-1 hover:shadow-[4px_4px_0px_0px_rgba(0,0,0,1)]"
                            >
                                <button
                                    v-if="getProductQuantity(product.id) > 0"
                                    @click.stop="removeFromCart(product)"
                                    class="absolute -top-2 -left-2 z-10 flex h-6 w-6 items-center justify-center border border-black bg-white font-bold text-black hover:bg-black hover:text-white"
                                >
                                    <X class="h-3 w-3" />
                                </button>
                                <div
                                    v-if="getProductQuantity(product.id) > 0"
                                    class="absolute -top-2 -right-2 z-10 flex h-6 w-6 items-center justify-center border border-black bg-black font-bold text-white text-xs"
                                >
                                    {{ getProductQuantity(product.id) }}
                                </div>

                                <div @click="addToCart(product)" class="flex p-4 flex-col items-center justify-center cursor-pointer min-h-[100px] border-b border-black">
                                    <h3 class="text-center text-sm font-bold uppercase leading-tight">{{ product.name }}</h3>
                                </div>
                                <div class="flex items-center justify-between p-3 bg-gray-100">
                                    <span class="text-xs font-bold tracking-widest">{{ formatPrice(product.price) }}</span>
                                    <div v-if="getProductQuantity(product.id) > 0" class="flex items-center space-x-2">
                                        <button @click.stop="decrementProductQuantity(product)" class="border border-black bg-white hover:bg-black hover:text-white p-0.5">
                                            <Minus class="h-3 w-3" />
                                        </button>
                                        <button @click.stop="incrementProductQuantity(product)" class="border border-black bg-white hover:bg-black hover:text-white p-0.5">
                                            <Plus class="h-3 w-3" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Section -->
                <div class="sticky top-6 flex flex-col space-y-6">
                    <!-- Save Order toggle -->
                    <div class="border border-black bg-white p-4 flex items-center justify-between">
                        <div class="flex flex-col">
                            <span class="text-sm font-bold uppercase tracking-wider text-black">Save Order</span>
                            <span class="text-xs text-gray-500 uppercase">{{ saveOrder ? 'DATABASE' : 'RECEIPT ONLY' }}</span>
                        </div>
                        <button 
                            @click="saveOrder = !saveOrder" 
                            class="relative h-6 w-12 border-2 border-black transition-colors"
                            :class="saveOrder ? 'bg-black' : 'bg-white'"
                        >
                            <span 
                                class="absolute top-0.5 block h-4 w-4 bg-white border border-black transition-transform duration-200"
                                :class="saveOrder ? 'translate-x-6' : 'translate-x-1 bg-black'"
                            ></span>
                        </button>
                    </div>

                    <!-- Payment Details -->
                    <div class="border border-black p-6 bg-white flex flex-col space-y-6">
                        <h2 class="text-sm font-bold uppercase tracking-widest border-b border-black pb-4">Payment Summary</h2>
                        
                        <div class="flex justify-between items-center bg-gray-100 p-4 border border-black">
                            <span class="text-sm font-bold uppercase tracking-widest">Total</span>
                            <span class="text-xl font-black">{{ formatPrice(total) }}</span>
                        </div>

                        <!-- Discount -->
                        <div class="border border-black p-4">
                            <div class="flex justify-between items-center mb-3">
                                <span class="text-sm font-bold uppercase">Discount %</span>
                                <button 
                                    @click="customDiscount = !customDiscount"
                                    class="text-xs font-bold uppercase underline"
                                >
                                    {{ customDiscount ? 'Disable' : 'Enable' }}
                                </button>
                            </div>
                            <input
                                v-if="customDiscount"
                                type="number"
                                v-model="customDiscountPercentage"
                                class="w-full border border-black p-2 text-sm focus:outline-none focus:ring-0"
                                min="0" max="100" step="1"
                                placeholder="0"
                            />
                        </div>

                        <!-- Amount Received -->
                        <div class="border border-black p-4">
                            <label class="block text-sm font-bold uppercase mb-3">Amount Received (DH)</label>
                            <input
                                type="number"
                                v-model="amountReceived"
                                class="w-full border-b border-black p-2 text-xl font-bold focus:outline-none focus:ring-0 text-right"
                                placeholder="0.00"
                                min="0" step="0.01"
                            />
                        </div>

                        <div v-if="amountReceived > 0" class="flex justify-between items-center p-4 border border-black" :class="change >= 0 ? 'bg-gray-100' : 'bg-black text-white'">
                            <span class="text-sm font-bold uppercase">Change</span>
                            <span class="text-lg font-bold">
                                {{ formatPrice(Math.max(0, change)) }}
                            </span>
                        </div>

                        <button
                            @click="showConfirmModal = true"
                            :disabled="!canSubmitOrder"
                            class="w-full border-2 border-black p-4 text-sm font-bold uppercase tracking-widest transition-all"
                            :class="canSubmitOrder ? 'bg-black text-white hover:bg-white hover:text-black hover:-translate-y-1 hover:shadow-[4px_4px_0px_0px_rgba(0,0,0,1)]' : 'bg-gray-200 text-gray-500 border-gray-200 cursor-not-allowed'"
                        >
                            Complete Order
                        </button>
                    </div>
                </div>
            </div>
        </main>

        <!-- Pop-ups -->
        
        <!-- Confirm Modal -->
        <div v-if="showConfirmModal" class="fixed inset-0 z-50 flex items-center justify-center bg-white/90 backdrop-blur-sm p-4">
            <div class="w-full max-w-sm border-2 border-black bg-white p-6 shadow-[8px_8px_0px_0px_rgba(0,0,0,1)]">
                <div class="flex justify-between items-center border-b border-black pb-4 mb-4">
                    <h3 class="text-lg font-black uppercase tracking-widest">Confirm</h3>
                    <button @click="showConfirmModal = false" class="text-black hover:text-gray-600">
                        <X class="h-6 w-6" />
                    </button>
                </div>
                
                <div class="space-y-4 max-h-60 overflow-y-auto mb-6 pr-2">
                    <div v-for="item in cart" :key="item.product.id" class="flex justify-between text-sm py-1 border-b border-gray-100">
                        <span class="font-bold">{{ item.quantity }}x {{ item.product.name }}</span>
                        <span>{{ formatPrice(item.product.price * item.quantity) }}</span>
                    </div>
                </div>

                <div class="space-y-2 border-t border-black pt-4 mb-6 text-sm font-bold">
                    <div class="flex justify-between">
                        <span>SUBTOTAL</span>
                        <span>{{ formatPrice(subtotal) }}</span>
                    </div>
                    <div v-if="customDiscount" class="flex justify-between">
                        <span>DISCOUNT</span>
                        <span>-{{ formatPrice(discountAmount) }}</span>
                    </div>
                    <div class="flex justify-between text-lg font-black pt-2 border-t border-black">
                        <span>TOTAL</span>
                        <span>{{ formatPrice(total) }}</span>
                    </div>
                </div>

                <button
                    @click="submitOrder"
                    :disabled="processing"
                    class="w-full flex justify-center items-center bg-black text-white border-2 border-black p-4 text-sm font-bold uppercase tracking-widest hover:bg-white hover:text-black transition-colors"
                >
                    <LoaderCircle v-if="processing" class="mr-2 h-5 w-5 animate-spin" />
                    {{ processing ? 'PROCESSING...' : 'CONFIRM & SHOW TICKET' }}
                </button>
            </div>
        </div>

        <!-- Ticket / Success Modal -->
        <div v-if="showSuccessModal" class="fixed inset-0 z-50 flex items-center justify-center bg-white/90 backdrop-blur-sm p-4">
            <div class="w-full max-w-sm border-2 border-black bg-white p-8 shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] flex flex-col">
                <div class="text-center mb-6">
                    <h3 class="text-3xl font-black uppercase tracking-widest mb-2">TICKET</h3>
                    <p class="text-xs uppercase font-bold text-gray-500">Order Successful</p>
                </div>
                
                <div class="font-mono text-sm space-y-2 border-t border-b border-dashed border-black py-6 mb-6">
                    <div v-for="item in orderDetails?.orderItems" :key="item.id" class="flex justify-between">
                        <span>{{ item.quantity }}x {{ item.product.name }}</span>
                        <span>{{ formatPrice(item.price * item.quantity) }}</span>
                    </div>
                    
                    <div class="pt-4 mt-4 border-t border-dashed border-black space-y-1">
                        <div class="flex justify-between">
                            <span>TOTAL</span>
                            <span>{{ formatPrice(orderDetails?.total) }}</span>
                        </div>
                        <div class="flex justify-between" v-if="(orderDetails?.discount ?? 0) > 0">
                            <span>DISCOUNT</span>
                            <span>-{{ formatPrice(orderDetails?.discount) }}</span>
                        </div>
                        <div class="flex justify-between mt-2 font-bold">
                            <span>PAID</span>
                            <span>{{ formatPrice(orderDetails?.mnt_recu) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>CHANGE</span>
                            <span>{{ formatPrice(orderDetails?.mnt_rendu) }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col space-y-4">
                    <button
                        @click="printReceipt"
                        class="w-full flex justify-center items-center bg-black text-white border-2 border-black p-4 text-sm font-bold uppercase tracking-widest hover:bg-white hover:text-black transition-colors"
                    >
                        <Printer class="mr-2 h-5 w-5" />
                        PRINT TICKET
                    </button>
                    <button
                        @click="closeSuccessModal"
                        class="w-full bg-white text-black border-2 border-black p-4 text-sm font-bold uppercase tracking-widest hover:bg-gray-100 transition-colors"
                    >
                        NEW ORDER
                    </button>
                </div>
            </div>
        </div>

        <!-- Error Alert -->
        <div v-if="errorMessage" class="fixed right-4 bottom-4 z-40 border-2 border-black bg-black text-white p-4 shadow-[4px_4px_0px_0px_rgba(255,255,255,1)]">
            <div class="flex items-center space-x-3">
                <AlertCircle class="h-5 w-5" />
                <p class="text-sm font-bold">{{ errorMessage }}</p>
                <button @click="errorMessage = ''" class="hover:text-gray-300">
                    <X class="h-5 w-5" />
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import { AlertCircle, Check, LoaderCircle, Minus, Plus, Printer, X } from 'lucide-vue-next';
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
            showSuccessModal.value = true; // this acts directly as our "Ticket" popup now
            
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
                    total: subtotal.value, // subtotal without discount
                    discount: orderDetails.value.discount,
                    mnt_recu: orderDetails.value.mnt_recu,
                    mnt_rendu: orderDetails.value.mnt_rendu
                }
            });
        } else {
            response = await axios.get(`/stock-order/receipt/${orderDetails.value.id}`);
        }

        if (response.data.success) {
            // Trigger thermal printer app or print window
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
