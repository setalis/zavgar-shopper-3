<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import { computed } from 'vue';
import type { HomepageBanner } from '@/types/shop';

const props = defineProps<{
    banner: HomepageBanner;
    promo?: boolean;
}>();

const large = computed(() => !props.promo && props.banner.size === 'large');
const hasBackground = computed(
    () =>
        props.banner.background_type === 'image' &&
        !!props.banner.background_image,
);
const hasAccent = computed(() => !!props.banner.accent_image);
const dark = computed(() => {
    const tint = props.banner.gradient;

    if (!tint) {
        return hasBackground.value;
    }

    const lightness = Number(tint.from.match(/oklch\(([\d.]+)/)?.[1]);

    return Number.isFinite(lightness)
        ? lightness < (lightness > 1 ? 70 : 0.7)
        : true;
});
const surfaceStyle = computed(() => {
    const tint = props.banner.gradient;

    if (hasBackground.value) {
        return {};
    }

    return tint
        ? { background: `linear-gradient(116deg, ${tint.from}, ${tint.to})` }
        : {};
});
const imageOverlay = computed(() => {
    const color = props.banner.gradient?.from;

    if (!hasBackground.value || !color) {
        return null;
    }

    return {
        background: `linear-gradient(90deg, ${color} 0%, color-mix(in oklch, ${color} 93%, transparent) 45%, color-mix(in oklch, ${color} 18%, transparent) 100%)`,
    };
});
const accentStyle = computed(() => {
    const tint = props.banner.overlay_gradient;

    return tint
        ? {
              background: `radial-gradient(ellipse at center, ${tint.from}, ${tint.to} 55%, transparent 76%)`,
          }
        : {};
});
const href = computed(() => {
    const value = props.banner.href?.trim();

    if (!value || /^(?:javascript|data|vbscript):/i.test(value)) {
        return null;
    }

    return value;
});
const linkComponent = computed(() =>
    href.value && /^(?:[a-z][a-z\d+.-]*:|\/\/|#)/i.test(href.value)
        ? 'a'
        : Link,
);
</script>

<template>
    <article
        :data-banner-id="banner.id"
        :data-banner-size="banner.size"
        class="relative isolate grid h-full min-w-0 overflow-hidden rounded-[21px] border border-[#c9e5f8] bg-[#e1f2fd]"
        :class="[
            large
                ? 'min-h-[280px] sm:min-h-[399px]'
                : banner.size === 'small' && !promo
                  ? 'min-h-[190px]'
                  : 'min-h-[240px]',
            hasAccent
                ? large
                    ? 'sm:grid-cols-[55%_45%]'
                    : 'sm:grid-cols-[58%_42%]'
                : 'grid-cols-1',
            dark ? 'text-white' : 'text-[#072746]',
        ]"
        :style="surfaceStyle"
    >
        <img
            v-if="hasBackground"
            :src="banner.background_image!"
            class="pointer-events-none absolute inset-0 -z-20 size-full object-cover object-[72%_center]"
            alt=""
            :loading="large ? 'eager' : 'lazy'"
        />
        <div
            v-if="imageOverlay"
            class="pointer-events-none absolute inset-0 -z-10"
            :style="imageOverlay"
            aria-hidden="true"
        />
        <div
            :class="[
                'relative z-10 flex min-w-0 flex-col justify-center',
                large ? 'p-5 sm:p-9 lg:p-12' : 'p-5 sm:p-7',
            ]"
        >
            <p
                v-if="banner.eyebrow"
                :style="{ color: banner.eyebrow_color ?? undefined }"
                class="flex items-center gap-2 text-[11px] leading-snug font-extrabold tracking-[.14em] uppercase"
            >
                <i class="inline-block h-[3px] w-5 shrink-0 bg-[#ffcc17]" />
                {{ banner.eyebrow }}
            </p>
            <h2
                :style="{ color: banner.title_color ?? undefined }"
                :class="[
                    'my-3 font-black tracking-tight break-words',
                    large
                        ? 'text-[clamp(2rem,5.1vw,5rem)] leading-[1.02]'
                        : 'text-[clamp(1.25rem,2.3vw,2rem)] leading-tight',
                ]"
            >
                {{ banner.title }}
                <span
                    v-if="banner.highlight"
                    :class="[
                        'block',
                        dark ? 'text-[#ffcc17]' : 'text-[#855800]',
                    ]"
                    >{{ banner.highlight }}</span
                >
            </h2>
            <p
                v-if="banner.description"
                :style="{ color: banner.text_color ?? undefined }"
                :class="[
                    'max-w-xl leading-relaxed break-words',
                    large ? 'text-sm sm:text-[17px]' : 'text-sm',
                ]"
            >
                {{ banner.description }}
            </p>
            <component
                :is="linkComponent"
                v-if="href && banner.button_text"
                :href="href"
                class="zd-btn zd-yellow mt-5 self-start text-left"
                >{{ banner.button_text }}
                <ArrowRight class="size-4 shrink-0" aria-hidden="true"
            /></component>
        </div>
        <div
            v-if="hasAccent"
            :class="[
                'relative flex min-w-0 items-center justify-center px-4 pb-4 sm:px-3 sm:py-4',
                large ? 'min-h-[170px] sm:min-h-[240px]' : 'min-h-[125px]',
            ]"
            aria-hidden="true"
        >
            <div
                v-if="banner.overlay_gradient"
                class="pointer-events-none absolute inset-0"
                :style="accentStyle"
            />
            <img
                :src="banner.accent_image!"
                :class="[
                    'relative z-1 w-full object-contain drop-shadow-xl',
                    large
                        ? 'max-h-[350px] max-w-[85%]'
                        : 'max-h-[180px] max-w-[85%]',
                ]"
                alt=""
                :loading="large ? 'eager' : 'lazy'"
            />
        </div>
    </article>
</template>
