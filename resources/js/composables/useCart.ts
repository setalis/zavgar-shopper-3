import { router } from '@inertiajs/vue3';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import * as cart from '@/routes/shop/cart';

type AddPayload = {
    product_id: number;
    variant_id?: number | null;
    quantity?: number;
};

export function useCart() {
    const { localized } = useLocalizedRoute();

    function add(payload: AddPayload, onFinish?: () => void): void {
        router.post(localized(cart.add.url()), payload, {
            preserveScroll: true,
            onFinish,
        });
    }

    function update(
        lineId: number,
        quantity: number,
        onFinish?: () => void,
    ): void {
        router.patch(
            localized(cart.update.url({ line: lineId })),
            { quantity },
            { preserveScroll: true, onFinish },
        );
    }

    function remove(lineId: number, onFinish?: () => void): void {
        router.delete(localized(cart.destroy.url({ line: lineId })), {
            preserveScroll: true,
            onFinish,
        });
    }

    function clear(onFinish?: () => void): void {
        router.delete(localized(cart.clear.url()), {
            preserveScroll: true,
            onFinish,
        });
    }

    return { add, update, remove, clear };
}
