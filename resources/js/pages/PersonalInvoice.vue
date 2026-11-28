<template>
    <PosLayout>
    <div class="min-h-full bg-gray-50">
        <!-- Header -->
        <header class="bg-white shadow-sm">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <h1 class="text-2xl font-semibold text-gray-900">Personal Invoice Generator</h1>
                <Link
                    href="/customer-order"
                    class="flex items-center rounded-lg bg-purple-600 px-4 py-2 text-sm font-medium text-white hover:bg-purple-700 focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 focus:outline-none"
                >
                    <ArrowLeft class="mr-2 h-5 w-5" />
                    Back to Orders
                </Link>
            </div>
        </header>

        <main class="mx-auto px-4 py-6 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Invoice Form Section -->
                <div class="space-y-6 lg:col-span-2">
                    <!-- Customer Information -->
                    <div class="rounded-lg bg-white p-6 shadow-sm border border-gray-200">
                        <h2 class="mb-4 text-lg font-medium text-gray-900">Customer Information</h2>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Customer Name</label>
                                <input
                                    v-model="customerName"
                                    type="text"
                                    class="block w-full rounded-lg border-gray-300 py-2.5 text-sm text-gray-900 bg-white focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    placeholder="Enter customer name"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Invoice Date</label>
                                <input
                                    v-model="invoiceDate"
                                    type="date"
                                    class="block w-full rounded-lg border-gray-300 py-2.5 text-sm text-gray-900 bg-white focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Product Management -->
                    <div class="rounded-lg bg-white p-6 shadow-sm border border-gray-200">
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="text-lg font-medium text-gray-900">Products</h2>
                            <button
                                @click="addNewProduct"
                                class="flex items-center rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none"
                            >
                                <Plus class="mr-2 h-4 w-4" />
                                Add Product
                            </button>
                        </div>

                        <div v-if="products.length === 0" class="py-8 text-center">
                            <Package class="mx-auto h-12 w-12 text-gray-400 mb-4" />
                            <p class="text-gray-600">No products added yet</p>
                            <p class="text-sm text-gray-500">Click "Add Product" to get started</p>
                        </div>

                        <div v-else class="space-y-4">
                            <div
                                v-for="(product, index) in products"
                                :key="index"
                                class="flex items-center space-x-4 rounded-lg border border-gray-200 p-4"
                            >
                                <div class="flex-1 grid grid-cols-1 gap-4 sm:grid-cols-4">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-700">Product Name</label>
                                        <input
                                            v-model="product.name"
                                            type="text"
                                            class="block w-full rounded-lg border-gray-300 py-2 text-sm text-gray-900 bg-white focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                            placeholder="Product name"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-700">Quantity</label>
                                        <input
                                            v-model.number="product.quantity"
                                            type="number"
                                            min="1"
                                            class="block w-full rounded-lg border-gray-300 py-2 text-sm text-gray-900 bg-white focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                            placeholder="1"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-700">Price (DH)</label>
                                        <input
                                            v-model.number="product.price"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            class="block w-full rounded-lg border-gray-300 py-2 text-sm text-gray-900 bg-white focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                            placeholder="0.00"
                                        />
                                    </div>
                                    <div class="flex items-end">
                                        <button
                                            @click="removeProduct(index)"
                                            class="flex items-center justify-center rounded-lg bg-red-100 p-2 text-red-600 hover:bg-red-200 focus:ring-2 focus:ring-red-500 focus:ring-offset-2 focus:outline-none"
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
                                Invoice Summary
                            </h2>
                        </div>
                        
                        <div class="space-y-4">
                            <!-- Invoice Items -->
                            <div v-if="products.length > 0" class="space-y-2">
                                <h3 class="text-sm font-medium text-gray-700">Items</h3>
                                <div class="max-h-64 overflow-y-auto">
                                    <div v-for="(product, index) in products" :key="index" class="flex justify-between items-center py-2 border-b border-gray-200">
                                        <div class="text-sm text-gray-700">
                                            <div class="font-medium">{{ product.name }}</div>
                                            <div class="text-xs text-gray-600">{{ product.quantity }} x {{ formatPrice(product.price) }}</div>
                                        </div>
                                        <span class="text-sm font-medium text-gray-900">{{ formatPrice(product.price * product.quantity) }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Total Display -->
                            <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                <span class="text-lg font-semibold text-gray-700">Total</span>
                                <span class="text-xl font-bold text-green-600">{{ formatPrice(total) }}</span>
                            </div>

                            <!-- Generate Invoice Button -->
                            <button
                                @click="generateInvoice"
                                :disabled="!canGenerateInvoice"
                                :class="[
                                    'w-full rounded-lg px-4 py-3 text-sm font-semibold text-white transition-colors focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none',
                                    canGenerateInvoice
                                        ? 'bg-gradient-to-r from-green-500 to-green-600 shadow-sm hover:from-green-600 hover:to-green-700'
                                        : 'cursor-not-allowed bg-gray-300',
                                ]"
                            >
                                Generate & Print Invoice
                            </button>

                            <!-- Clear All Button -->
                            <button
                                @click="clearAll"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 focus:outline-none"
                            >
                                Clear All
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </main>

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
                    <button @click="errorMessage = ''" class="text-red-400 hover:text-red-500">
                        <X class="h-5 w-5" />
                    </button>
                </div>
            </div>
        </div>
    </div>
    </PosLayout>
</template>

<script setup lang="ts">
import PosLayout from '@/layouts/PosLayout.vue';
import { Link } from '@inertiajs/vue3';
import { AlertCircle, ArrowLeft, FileText, Package, Plus, Trash2, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Product {
    name: string;
    quantity: number;
    price: number;
}

// State
const customerName = ref<string>('');
const invoiceDate = ref<string>(new Date().toISOString().split('T')[0]);
const products = ref<Product[]>([]);
const errorMessage = ref<string>('');

// Computed
const total = computed(() => {
    return products.value.reduce((sum, product) => sum + (product.price * product.quantity), 0);
});

const canGenerateInvoice = computed(() => {
    return products.value.length > 0 && 
           products.value.every(p => p.name.trim() && p.quantity > 0 && p.price >= 0) &&
           customerName.value.trim() !== '';
});

// Methods
const showError = (message: string) => {
    errorMessage.value = message;
    setTimeout(() => {
        errorMessage.value = '';
    }, 5000);
};

const addNewProduct = () => {
    products.value.push({
        name: '',
        quantity: 1,
        price: 0
    });
};

const removeProduct = (index: number) => {
    products.value.splice(index, 1);
};

const clearAll = () => {
    products.value = [];
    customerName.value = '';
    invoiceDate.value = new Date().toISOString().split('T')[0];
};

const formatPrice = (price: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'MAD',
    }).format(price);
};

const generateInvoice = () => {
    if (!canGenerateInvoice.value) {
        showError('Please fill in all required fields');
        return;
    }

    try {
        const invoiceData = {
            customerName: customerName.value,
            date: invoiceDate.value,
            items: products.value.map(p => ({
                name: p.name,
                quantity: p.quantity,
                price: p.price,
                subtotal: p.price * p.quantity
            })),
            total: total.value
        };

        // Open print window
        const printWindow = window.open('', '_blank', 'width=400,height=600,toolbar=no,scrollbars=no');
        if (printWindow) {
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Facture - ${invoiceData.customerName}</title>
                    <style>
                        body {
                            margin: 0;
                            padding: 10px;
                            font-family: 'Arial', 'Helvetica', sans-serif;
                            font-size: 14px;
                        }
                        .receipt {
                            width: 100%;
                            max-width: 300px;
                            margin: 0 auto;
                        }
                        .header, .footer {
                            text-align: center;
                            margin: 10px 0;
                        }
                        .divider {
                            border-top: 1px dashed #000;
                            margin: 10px 0;
                            text-align: center;
                        }
                        .items {
                            width: 100%;
                            margin: 10px 0;
                        }
                        .item-row {
                            display: flex;
                            justify-content: space-between;
                            margin: 2px 0;
                        }
                        .item-name {
                            flex: 2;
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
                            <h2>SALADAY</h2>
                            <p>Facture Personnelle</p>
                            <p>instagram : @saladay.meeka</p>
                            <p>téléphone : 06 03 82 29 54</p>
                        </div>

                        <div class="divider"></div>

                        <div>
                            <p>Client: ${invoiceData.customerName}</p>
                            <p>Date: ${new Date(invoiceData.date).toLocaleDateString('fr-FR')}</p>
                            <p>Facture #: FAC-${Date.now().toString().slice(-6)}</p>
                        </div>

                        <div class="divider"></div>

                        <div class="items">
                            <div class="item-row">
                                <span class="item-name"><strong>Produit</strong></span>
                                <span class="item-qty"><strong>Qnt</strong></span>
                                <span class="item-price"><strong>Prix</strong></span>
                            </div>
                            <div class="divider"></div>
                            ${invoiceData.items.map(item => `
                                <div class="item-row">
                                    <span class="item-name">${item.name}</span>
                                    <span class="item-qty">${item.quantity}</span>
                                    <span class="item-price">${formatPrice(item.price)}</span>
                                </div>
                            `).join('')}
                        </div>

                        <div class="divider"></div>

                        <div class="summary">
                            <div class="item-row total-row">
                                <span>TOTAL:</span>
                                <span>${formatPrice(invoiceData.total)}</span>
                            </div>
                        </div>

                        <div class="double-divider"></div>

                        <div class="footer">
                            <p>Merci de votre visite!</p>
                            <p>Facture personnelle - non sauvegardée</p>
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
            printWindow.document.close();
        }
    } catch (error) {
        console.error('Invoice generation error:', error);
        showError('Failed to generate invoice. Please try again.');
    }
};
</script>

<style scoped>
/* Custom styles for the invoice generator */
</style>
