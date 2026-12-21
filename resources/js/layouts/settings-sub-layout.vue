<script setup lang="ts">
import { useTrans } from '@/composables/useTrans';

const { t } = useTrans();
</script>

<template>
    <section class="w-full">
        <div class="mb-5 border-b border-[#d9e5ee] pb-4">
            <h1 class="zd-account-title">{{ t('settings.layout.title') }}</h1>
            <p class="zd-subtitle mt-2">
                {{ t('settings.layout.description') }}
            </p>
        </div>
        <slot />
    </section>
</template>
