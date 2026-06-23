<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, Head, router } from '@inertiajs/vue3';
import { useCartStore } from '@/stores/cartStore';
import { onMounted } from 'vue';

const props = defineProps({ items: Array });
const cart = useCartStore();

onMounted(() => cart.syncFromServer(props.items));

const rupiah = (n) => new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', maximumFractionDigits: 0
}).format(n);

const updateQty = (item, newQty) => {
    router.patch(route('cart.update', item.id), { qty: newQty }, {
        preserveState: true,
        onSuccess: () => cart.updateQty(item.product_id, newQty),
    });
};

const hapusItem = (item) => {
    if (!confirm('Hapus item ini dari keranjang?')) return;
    router.delete(route('cart.destroy', item.id), {
        preserveState: true,
        onSuccess: () => cart.removeItem(item.product_id),
    });
};
</script>

<template>
    <AppLayout>
        <Head title="Keranjang Belanja" />

        <div class="max-w-4xl mx-auto px-4 py-8">
            <h1 class="text-2xl font-bold mb-6">
                🛒 Keranjang Belanja
                <span class="text-violet-600">({{ cart.count }} item)</span>
            </h1>

            <div v-if="cart.items.length === 0" class="text-center py-20">
                <p class="text-6xl mb-4">🛒</p>
                <p class="text-xl text-gray-500">Keranjang belanja kosong.</p>
                <Link href="/products" class="text-violet-600 hover:underline mt-2 block">
                    Mulai Belanja →
                </Link>
            </div>

            <div v-else class="space-y-4">
                <div v-for="item in cart.items" :key="item.product_id"
                    class="card flex gap-4 items-center">
                    <img :src="item.product?.image
                        ? '/storage/'+item.product.image
                        : '/img/no-image.png'"
                        class="w-20 h-20 object-cover rounded-xl" />

                    <div class="flex-1">
                        <h3 class="font-semibold">{{ item.product?.name }}</h3>
                        <p class="text-violet-600 font-bold">
                            {{ rupiah(item.product?.price) }}
                        </p>
                        <p class="text-xs text-gray-400">
                            Stok: {{ item.product?.stock }} unit
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <button @click="updateQty(item, Math.max(1, item.qty - 1))"
                            :disabled="item.qty <= 1"
                            class="w-8 h-8 rounded-lg border flex items-center justify-center hover:bg-gray-100 disabled:opacity-40">
                            −
                        </button>
                        <span class="w-10 text-center font-mono">{{ item.qty }}</span>
                        <button @click="updateQty(item, Math.min(item.product?.stock, item.qty + 1))"
                            :disabled="item.qty >= item.product?.stock"
                            class="w-8 h-8 rounded-lg border flex items-center justify-center hover:bg-gray-100 disabled:opacity-40">
                            +
                        </button>
                    </div>

                    <p class="text-right font-bold w-32">
                        {{ rupiah(item.product?.price * item.qty) }}
                    </p>

                    <button @click="hapusItem(item)"
                        class="text-red-400 hover:text-red-600 text-xl">
                        🗑
                    </button>
                </div>

                <div class="card mt-6">
                    <div class="flex justify-between items-center mb-4">
                        <span class="text-lg font-bold">Total Belanja</span>
                        <span class="text-2xl font-bold text-violet-600">
                            {{ rupiah(cart.total) }}
                        </span>
                    </div>
                    <Link href="/checkout"
                        class="block w-full text-center bg-violet-600 text-white py-3 rounded-xl font-bold text-lg hover:bg-violet-700 transition-colors">
                        ✅ Checkout Sekarang →
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
