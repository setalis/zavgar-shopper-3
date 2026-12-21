<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { NavMenuItem } from '@/types/shop';

defineProps<{ item: NavMenuItem }>();
defineEmits<{ closeMenu: [] }>();
</script>

<template>
    <li>
        <component
            :is="/^https?:\/\//i.test(item.href) ? 'a' : Link"
            :href="item.href"
            class="zd-mega-sub"
            @click="$emit('closeMenu')"
            >{{ item.title }}</component
        >
        <ul
            v-if="item.children.length"
            class="ml-3 grid gap-1 border-l border-[#d9e5ee] pl-2"
        >
            <CatalogMegaLink
                v-for="child in item.children"
                :key="child.id"
                :item="child"
                @close-menu="$emit('closeMenu')"
            />
        </ul>
    </li>
</template>
