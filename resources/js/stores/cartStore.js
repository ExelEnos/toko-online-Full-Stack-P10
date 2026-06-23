import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useCartStore = defineStore('cart', () => {
    const items = ref([])

    const count = computed(() =>
        items.value.reduce((sum, item) => sum + item.qty, 0)
    )

    const total = computed(() =>
        items.value.reduce(
            (sum, item) => sum + item.product.price * item.qty,
            0
        )
    )

    function syncFromServer(serverItems) {
        items.value = serverItems
    }

    function addItem(product, qty = 1) {
        const existing = items.value.find(i => i.product_id === product.id)
        if (existing) {
            existing.qty += qty
        } else {
            items.value.push({
                product_id: product.id,
                product: product,
                qty: qty,
            })
        }
    }

    function updateQty(productId, qty) {
        const item = items.value.find(i => i.product_id === productId)
        if (item) item.qty = qty
    }

    function removeItem(productId) {
        items.value = items.value.filter(i => i.product_id !== productId)
    }

    function clearCart() {
        items.value = []
    }

    return {
        items, count, total,
        syncFromServer, addItem, updateQty, removeItem, clearCart,
    }
})
