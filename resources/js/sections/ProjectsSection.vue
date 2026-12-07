<script setup lang="ts">
import ProjectCard from '@/components/ProjectCard.vue';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/composables/useTrans';
import { Project, ProjectsSettings } from '@/types';
import { useMediaQuery } from '@vueuse/core';
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    projects: Project[];
    projectsSettings: ProjectsSettings;
}>();

const { t } = useTrans();

const activeCategory = ref('All');
const sortBy = ref('newest'); // 'newest', 'oldest', 'alphabetical'
const showAllProjects = ref(false);
const isMounted = ref(false);
const isMedium = useMediaQuery('(min-width: 48rem)');
const isLarge = useMediaQuery('(min-width: 64rem)');
const isExtraLarge = useMediaQuery('(min-width: 80rem)');

onMounted(() => {
    isMounted.value = true;
});

const initialProjectCount = computed(() => {
    if (!isMounted.value) return 2;
    if (isExtraLarge.value) return 8;
    if (isLarge.value) return 6;
    if (isMedium.value) return 4;
    return 2;
});

watch([activeCategory, sortBy], () => {
    showAllProjects.value = false;
});

const categories = computed(() => {
    const tags = props.projects.flatMap((p) => p.tags || []);
    return ['All', ...new Set(tags)];
});

const filteredProjects = computed(() => {
    let result = [...props.projects];

    if (activeCategory.value !== 'All') {
        result = result.filter((p) => p.tags?.includes(activeCategory.value));
    }

    result.sort((a, b) => {
        if (sortBy.value === 'newest') {
            return (
                new Date(b.completed_at || 0).getTime() -
                new Date(a.completed_at || 0).getTime()
            );
        }
        if (sortBy.value === 'oldest') {
            return (
                new Date(a.completed_at || 0).getTime() -
                new Date(b.completed_at || 0).getTime()
            );
        }
        if (sortBy.value === 'alphabetical') {
            return a.title.localeCompare(b.title);
        }
        return 0;
    });

    return result;
});

const visibleProjects = computed(() =>
    showAllProjects.value
        ? filteredProjects.value
        : filteredProjects.value.slice(0, initialProjectCount.value),
);
</script>

<template>
    <section
        id="main-projects"
        class="main-projects w-full px-5 py-14 md:py-20"
    >
        <div class="mx-auto max-w-7xl">
            <div class="mb-12">
                <h2
                    v-if="projectsSettings.projects_title"
                    class="text-4xl font-bold text-gray-900 md:text-5xl dark:text-white"
                >
                    {{ projectsSettings.projects_title }}
                </h2>
                <div
                    v-if="projectsSettings.projects_title"
                    class="mt-2 h-1.5 w-20 rounded-full bg-(--home-accent-solid)"
                ></div>
            </div>
            <div
                class="mb-10 flex flex-wrap items-center justify-between gap-6"
            >
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="cat in categories"
                        :key="cat"
                        @click="activeCategory = cat"
                        :class="[
                            'cursor-pointer rounded-full border-2 px-5 py-2.5 text-sm font-semibold transition-all duration-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 dark:focus-visible:outline-indigo-300',
                            activeCategory === cat
                                ? 'scale-105 transform border-(--home-accent-solid) bg-(--home-accent-solid) text-white shadow-md'
                                : 'border-transparent bg-white text-gray-600 hover:border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:border-gray-600',
                        ]"
                    >
                        {{ cat === 'All' ? t('projects.all') : cat }}
                    </button>
                </div>

                <div class="min-w-45">
                    <label class="text-lg" for="sorting-list">{{
                        t('projects.sorting-label')
                    }}</label>
                    <div class="relative mt-2">
                        <select
                            name="sorting-list"
                            id="sorting-list"
                            v-model="sortBy"
                            class="text-md w-full cursor-pointer appearance-none rounded-xl border-gray-200 bg-white px-4 py-2.5 pr-10 font-medium shadow-sm transition-all focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                        >
                            <option value="newest">
                                {{ t('projects.options.latest-first') }}
                            </option>
                            <option value="oldest">
                                {{ t('projects.options.oldest-first') }}
                            </option>
                            <option value="alphabetical">
                                {{ t('projects.options.by-name') }}
                            </option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-500"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 9l-7 7-7-7"
                                />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative">
                <TransitionGroup
                    id="projects-list"
                    name="project-list"
                    tag="div"
                    class="grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
                >
                    <ProjectCard
                        v-for="project in visibleProjects"
                        :key="project.id"
                        :project="project"
                    />
                </TransitionGroup>

                <div
                    v-if="filteredProjects.length === 0"
                    class="py-20 text-center text-gray-500"
                >
                    {{ t('projects.empty') }}
                </div>
                <div
                    v-if="
                        !showAllProjects &&
                        filteredProjects.length > initialProjectCount
                    "
                    class="mt-10 flex justify-center"
                >
                    <Button
                        type="button"
                        size="xl"
                        class="cursor-pointer rounded-lg bg-(--home-accent-solid) text-white hover:bg-(--home-accent-hover)"
                        aria-controls="projects-list"
                        @click="showAllProjects = true"
                    >
                        {{ t('projects.show-more') }}
                    </Button>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.project-list-move,
.project-list-enter-active,
.project-list-leave-active {
    transition: all 0.5s cubic-bezier(0.55, 0, 0.1, 1);
}

.project-list-move {
    transition: transform 0.6s cubic-bezier(0.55, 0, 0.1, 1);
    backface-visibility: hidden;
}

.project-list-enter-from,
.project-list-leave-to {
    opacity: 0;
    transform: scale(0.9) translateY(30px);
}

.project-list-leave-active {
    position: absolute;
}
</style>
