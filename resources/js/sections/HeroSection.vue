<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { GradientText } from '@/components/ui/gradient-text';
import { useTrans } from '@/composables/useTrans';
import { HeroSettings } from '@/types';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps<{
    heroSettings: HeroSettings;
}>();

const { t } = useTrans();

const activeButtonsCount = computed(() => {
    let count = 0;
    if (props.heroSettings.hero_button_about) count++;
    if (props.heroSettings.hero_button_contact) count++;
    return count;
});

const gridConfigClasses = computed(() => {
    return activeButtonsCount.value === 2
        ? 'grid-cols-2'
        : 'grid-cols-1 justify-items-center';
});

const heroElement = ref<HTMLElement | null>(null);
const isHeroVisible = ref(false);
const isPageVisible = ref(true);
let observer: IntersectionObserver | null = null;

const updatePageVisibility = () => {
    isPageVisible.value = !document.hidden;
};

onMounted(() => {
    updatePageVisibility();
    document.addEventListener('visibilitychange', updatePageVisibility);

    if ('IntersectionObserver' in window && heroElement.value) {
        observer = new IntersectionObserver(([entry]) => {
            isHeroVisible.value = entry.isIntersecting;
        });
        observer.observe(heroElement.value);
    } else {
        isHeroVisible.value = true;
    }
});

onUnmounted(() => {
    observer?.disconnect();
    document.removeEventListener('visibilitychange', updatePageVisibility);
});

const goToAbout = () => {
    const el = document.getElementById('main-about');
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
};

const goToContact = () => {
    const el = document.getElementById('main-contact');
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
};
</script>

<template>
    <section
        ref="heroElement"
        id="main-hero"
        :class="[
            'main-hero w-full overflow-hidden bg-[#f3f5fc] px-5 dark:bg-[#101521]',
            { 'main-hero--active': isHeroVisible && isPageVisible },
        ]"
    >
        <div
            aria-hidden="true"
            class="pixel-sky pointer-events-none absolute inset-0 text-indigo-700 dark:text-indigo-300"
        >
            <svg
                v-for="side in ['left', 'right']"
                :key="side"
                :class="['pixel-constellation', `pixel-constellation--${side}`]"
                viewBox="0 0 280 500"
                fill="none"
            >
                <g class="pixel-lines" stroke="currentColor">
                    <path d="M48 116V150H115V185" />
                    <path d="M115 225V270H215V300" />
                    <path d="M48 150H24V213H54" />
                    <path d="M115 270V356H145V405H200" />
                    <path d="M145 356V430H98" />
                </g>
                <g
                    class="pixel-devices"
                    stroke="currentColor"
                    shape-rendering="crispEdges"
                >
                    <path
                        d="M26 84H70V108H26z M44 108V116 M52 108V116 M38 116H58"
                    />
                    <path d="M32 90H64V102H32z" />
                    <path d="M94 185H136V225H94z M94 198H136 M94 211H136" />
                    <path
                        d="M101 191H105 M101 204H105 M101 217H105 M111 191H129 M111 204H129 M111 217H129"
                    />
                    <path
                        d="M194 306H198V302H204V300H226V302H232V306H236V338H232V342H226V344H204V342H198V338H194z"
                    />
                    <path
                        d="M194 310H198V314H232V310H236 M194 322H198V326H232V322H236 M194 334H198V338H232V334H236"
                    />
                </g>
                <g fill="currentColor" shape-rendering="crispEdges">
                    <path
                        d="M20 209h8v8h-8z M50 209h8v8h-8z M141 401h8v8h-8z M196 401h8v8h-8z M94 426h8v8h-8z"
                    />
                    <g class="pixel-spark pixel-spark--one">
                        <path
                            d="M44 146h8v8h-8z M48 138h4v4h-4z M36 150h4v4h-4z"
                        />
                    </g>
                    <g class="pixel-spark pixel-spark--two">
                        <path
                            d="M111 266h8v8h-8z M119 258h4v4h-4z M103 270h4v4h-4z"
                        />
                    </g>
                    <g class="pixel-spark pixel-spark--three">
                        <path
                            d="M141 352h8v8h-8z M133 344h4v4h-4z M153 348h4v4h-4z M145 364h4v4h-4z"
                        />
                    </g>
                    <g class="pixel-data pixel-data--first">
                        <path
                            fill-rule="evenodd"
                            d="M-4 -6h8v12h-8z M-2 -4v8h4v-8z"
                        />
                    </g>
                    <g class="pixel-data pixel-data--second">
                        <path d="M-1 -6h3v10h2v2h-7v-2h2z" />
                    </g>
                </g>
            </svg>
        </div>
        <div
            class="relative z-10 container mx-auto flex min-h-screen max-w-4xl flex-col items-center justify-center"
        >
            <div
                v-if="heroSettings.hero_title"
                class="mb-2 rounded-2xl bg-white/95 px-4 py-2 dark:bg-[#080d1a]/95"
            >
                <GradientText
                    as="h1"
                    class="text-center text-[clamp(2.25rem,10.5vw,3rem)] leading-none font-bold [--gradient-text-end:#be185d] [--gradient-text-last:#3730a3] [--gradient-text-middle:#7e22ce] [--gradient-text-start:#3730a3] sm:text-6xl md:text-8xl dark:[--gradient-text-end:#f9a8d4] dark:[--gradient-text-last:#a5b4fc] dark:[--gradient-text-middle:#d8b4fe] dark:[--gradient-text-start:#a5b4fc]"
                    >{{ heroSettings.hero_title }}</GradientText
                >
            </div>
            <h2
                v-if="heroSettings.hero_description"
                class="mb-4 text-center text-2xl font-bold uppercase sm:text-3xl md:text-5xl"
            >
                {{ heroSettings.hero_description }}
            </h2>
            <div
                class="relative mb-8 flex h-50 w-50 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#0f3045] text-white sm:h-75 sm:w-75"
            >
                <img
                    v-if="heroSettings.hero_image"
                    :src="heroSettings.hero_image"
                    :alt="t('home.avatar')"
                    width="300"
                    height="300"
                    class="aspect-square size-full object-cover"
                    loading="eager"
                    fetchpriority="high"
                />
                <span v-else>{{ t('home.avatar') }}</span>
            </div>
            <div
                v-if="activeButtonsCount"
                :class="['grid gap-4 md:gap-6', gridConfigClasses]"
            >
                <Button
                    v-if="heroSettings.hero_button_about"
                    class="cursor-pointer rounded-lg bg-(--home-accent-solid) px-4 text-base text-white hover:bg-(--home-accent-hover) sm:px-6 sm:text-xl md:text-2xl"
                    variant="default"
                    size="xl2"
                    @click="goToAbout"
                    >{{ heroSettings.hero_button_about }}</Button
                >
                <Button
                    v-if="heroSettings.hero_button_contact"
                    class="cursor-pointer rounded-lg px-4 text-base sm:px-6 sm:text-xl md:text-2xl"
                    variant="secondary"
                    size="xl2"
                    @click="goToContact"
                    >{{ heroSettings.hero_button_contact }}</Button
                >
            </div>
        </div>
    </section>
</template>

<style scoped>
.main-hero {
    font-family: 'Onest', sans-serif;
    position: relative;
}

.pixel-sky {
    background-image:
        linear-gradient(
            color-mix(in srgb, currentColor 6%, transparent) 1px,
            transparent 1px
        ),
        linear-gradient(
            90deg,
            color-mix(in srgb, currentColor 6%, transparent) 1px,
            transparent 1px
        );
    background-size: 32px 32px;
}

.pixel-constellation {
    position: absolute;
    top: 50%;
    width: clamp(150px, 30vw, 360px);
    height: auto;
    opacity: 0.45;
    transform: translateY(-50%);
}

.pixel-constellation--left {
    left: max(0px, calc((100% - 1440px) / 2));
}

.pixel-constellation--right {
    right: max(0px, calc((100% - 1440px) / 2));
    transform: translateY(-50%) scaleX(-1);
}

.pixel-lines {
    opacity: 0.6;
    stroke-width: 1.5;
}

.pixel-devices {
    stroke-width: 2.5;
}

.pixel-data {
    opacity: 0;
    animation-duration: 7s;
    animation-timing-function: steps(16, end);
    animation-iteration-count: infinite;
    animation-play-state: paused;
}

.pixel-data--first {
    animation-name: pixel-data-first;
}

.pixel-data--second {
    animation-name: pixel-data-second;
    animation-delay: -3.5s;
}

.pixel-constellation--right .pixel-data {
    animation-delay: -2s;
}

.pixel-constellation--right .pixel-data--second {
    animation-delay: -5.5s;
}

.pixel-spark {
    opacity: 0.55;
    animation: pixel-glow 5s steps(2, end) infinite paused;
}

.pixel-spark--two {
    animation-delay: -1.5s;
}

.pixel-spark--three {
    animation-delay: -3s;
}

.pixel-constellation--right .pixel-spark--one {
    animation-delay: -2s;
}

.pixel-constellation--right .pixel-spark--two {
    animation-delay: -3.5s;
}

.pixel-constellation--right .pixel-spark--three {
    animation-delay: -4.5s;
}

.main-hero--active .pixel-spark,
.main-hero--active .pixel-data {
    animation-play-state: running;
}

.main-hero:not(.main-hero--active) :deep(.gradient_text) {
    animation-play-state: paused;
}

@keyframes pixel-glow {
    0%,
    100% {
        opacity: 0.4;
    }
    50% {
        opacity: 1;
    }
}

@keyframes pixel-data-first {
    0% {
        opacity: 0;
        transform: translate(48px, 116px);
    }
    5% {
        opacity: 1;
    }
    25% {
        transform: translate(48px, 150px);
    }
    70% {
        transform: translate(115px, 150px);
    }
    95% {
        opacity: 1;
    }
    100% {
        opacity: 0;
        transform: translate(115px, 185px);
    }
}

@keyframes pixel-data-second {
    0% {
        opacity: 0;
        transform: translate(115px, 225px);
    }
    5% {
        opacity: 1;
    }
    25% {
        transform: translate(115px, 270px);
    }
    80% {
        transform: translate(215px, 270px);
    }
    95% {
        opacity: 1;
    }
    100% {
        opacity: 0;
        transform: translate(215px, 300px);
    }
}

@media (max-width: 639px) {
    .pixel-constellation {
        width: clamp(60px, (100% - 200px) * 0.56, 150px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .pixel-spark,
    .pixel-data,
    .main-hero :deep(.gradient_text) {
        animation: none;
    }
}
</style>
