<script setup lang="ts">
import { computed } from 'vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTrans } from '@/composables/useTrans';
import type { NovaPoshtaDeliveryType, NovaPoshtaSelection } from '@/types/shop';

const props = defineProps<{
    type: NovaPoshtaDeliveryType;
    errors: Partial<Record<string, string>>;
}>();

const selection = defineModel<NovaPoshtaSelection>({ required: true });

const { t } = useTrans();

const usesWarehouse = computed<boolean>(() => props.type !== 'courier');

function fieldError(key: keyof NovaPoshtaSelection): string | undefined {
    return props.errors[`np.${key}`];
}

function setField(
    field: keyof NovaPoshtaSelection,
    value: string | number,
): void {
    selection.value = { ...selection.value, [field]: String(value) };
}
</script>

<template>
    <div class="space-y-4">
        <div class="grid gap-2">
            <Label for="np_city">{{ t('shop.checkout.np.city') }}</Label>
            <Input
                id="np_city"
                :model-value="selection.city_name"
                :placeholder="t('shop.checkout.np.city_placeholder')"
                :aria-invalid="Boolean(fieldError('city_name')) || undefined"
                autocomplete="address-level2"
                @update:model-value="setField('city_name', $event)"
            />
            <p v-if="fieldError('city_name')" class="text-xs text-destructive">
                {{ fieldError('city_name') }}
            </p>
        </div>

        <div v-if="usesWarehouse" class="grid gap-2">
            <Label for="np_warehouse">
                {{
                    type === 'postomat'
                        ? t('shop.checkout.np.postomat')
                        : t('shop.checkout.np.warehouse')
                }}
            </Label>
            <Input
                id="np_warehouse"
                :model-value="selection.warehouse_name"
                :placeholder="t('shop.checkout.np.warehouse_placeholder')"
                :aria-invalid="
                    Boolean(fieldError('warehouse_name')) || undefined
                "
                @update:model-value="setField('warehouse_name', $event)"
            />
            <p
                v-if="fieldError('warehouse_name')"
                class="text-xs text-destructive"
            >
                {{ fieldError('warehouse_name') }}
            </p>
        </div>

        <template v-else>
            <div class="grid gap-2">
                <Label for="np_street">{{
                    t('shop.checkout.np.street')
                }}</Label>
                <Input
                    id="np_street"
                    :model-value="selection.street_name"
                    autocomplete="address-line1"
                    :aria-invalid="
                        Boolean(fieldError('street_name')) || undefined
                    "
                    @update:model-value="setField('street_name', $event)"
                />
                <p
                    v-if="fieldError('street_name')"
                    class="text-xs text-destructive"
                >
                    {{ fieldError('street_name') }}
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="np_house">{{
                        t('shop.checkout.np.house')
                    }}</Label>
                    <Input
                        id="np_house"
                        :model-value="selection.house"
                        :aria-invalid="
                            Boolean(fieldError('house')) || undefined
                        "
                        @update:model-value="setField('house', $event)"
                    />
                    <p
                        v-if="fieldError('house')"
                        class="text-xs text-destructive"
                    >
                        {{ fieldError('house') }}
                    </p>
                </div>
                <div class="grid gap-2">
                    <Label for="np_flat">{{
                        t('shop.checkout.np.flat')
                    }}</Label>
                    <Input
                        id="np_flat"
                        :model-value="selection.flat"
                        @update:model-value="setField('flat', $event)"
                    />
                </div>
            </div>
        </template>
    </div>
</template>
