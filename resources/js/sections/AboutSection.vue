<script setup lang="ts">
import { TimelineList } from '@/components/ui/timeline-list';
import { AboutSettings } from '@/types';

defineProps<{
    aboutSettings: AboutSettings;
}>();
</script>

<template>
    <section id="main-about" class="main-about w-full px-5 py-14 md:py-20">
        <div
            class="container mx-auto flex max-w-5xl flex-col items-center justify-center"
        >
            <h2
                v-if="aboutSettings.about_title"
                class="text-center text-4xl font-bold md:text-5xl"
            >
                {{ aboutSettings.about_title }}
            </h2>

            <TimelineList
                v-if="
                    aboutSettings.about_timeline &&
                    aboutSettings.about_timeline.length > 0
                "
                :aboutTimeline="aboutSettings.about_timeline"
                class="my-8 text-base md:my-10 md:text-lg"
            />

            <ul
                v-if="
                    aboutSettings.about_skills &&
                    aboutSettings.about_skills.length > 0
                "
                class="flex w-full list-none flex-col gap-4 text-left text-base leading-relaxed md:text-lg"
            >
                <li
                    v-for="(skill, index) in aboutSettings.about_skills"
                    :key="index"
                    class="skill relative pl-7"
                >
                    <span class="font-semibold">{{ skill.category }}:</span>
                    {{ skill.content }}
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.main-about {
    font-family: 'Onest', sans-serif;
}

.skill::before {
    position: absolute;
    top: 0.3em;
    left: 0;
    width: 18px;
    height: 18px;
    content: '';
    background-color: var(--home-accent);
    mask: url('@/assets/images/checkmark.svg') center / contain no-repeat;
}
</style>
