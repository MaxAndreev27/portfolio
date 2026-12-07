<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { GradientText } from '@/components/ui/gradient-text';
import { useTrans } from '@/composables/useTrans';
import { HeroSettings } from '@/types';
import { computed, onMounted, ref } from 'vue';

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

const isBackgroundAnimated = ref(false);

// Start the decorative background drift only after the page has loaded,
// so it doesn't repaint the hero while the LCP element is being rendered.
onMounted(() => {
    const start = () => {
        isBackgroundAnimated.value = true;
    };

    if (document.readyState === 'complete') {
        setTimeout(start, 500);
    } else {
        window.addEventListener('load', () => setTimeout(start, 500), {
            once: true,
        });
    }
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
        id="main-hero"
        :class="[
            'main-hero w-full px-5',
            { 'main-hero--animated': isBackgroundAnimated },
        ]"
    >
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 hidden bg-[#060a18]/80 dark:block"
        ></div>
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
    background-image: url('@/assets/images/heroBg768.webp');
    background-size: cover;
    background-position: center 25%;
    background-color: #e0edfe;
    font-family: 'Onest', sans-serif;
    position: relative;
}

.main-hero--animated {
    animation: animate-bg 30s ease infinite;
}

@media (min-width: 769px) {
    .main-hero {
        background-image: url('@/assets/images/heroBg1920.webp');
    }
}

@media (min-width: 1921px) {
    .main-hero {
        background-image: url('@/assets/images/heroBg2560.webp');
    }
}

@keyframes animate-bg {
    0% {
        background-position: center 25%;
    }
    50% {
        background-position: center 50%;
    }
    100% {
        background-position: center 25%;
    }
}
</style>
