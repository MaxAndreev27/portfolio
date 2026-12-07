<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import { useTrans } from '@/composables/useTrans';
import { useMediaQuery } from '@vueuse/core';
import { Monitor, Moon, Sun } from 'lucide-vue-next';
import { computed } from 'vue';

const { appearance, updateAppearance } = useAppearance();
const { t } = useTrans();

const {
    showLabel = false,
    showSystem = true,
    compact = false,
} = defineProps<{
    showLabel?: boolean;
    showSystem?: boolean;
    compact?: boolean;
}>();

const systemIsDark = useMediaQuery('(prefers-color-scheme: dark)');
const tabs = [
    { value: 'light', Icon: Sun },
    { value: 'dark', Icon: Moon },
    { value: 'system', Icon: Monitor },
] as const;
const visibleTabs = computed(() =>
    showSystem ? tabs : tabs.filter((tab) => tab.value !== 'system'),
);
const selectedAppearance = computed(() =>
    !showSystem && appearance.value === 'system'
        ? systemIsDark.value
            ? 'dark'
            : 'light'
        : appearance.value,
);
</script>

<template>
    <div
        class="inline-flex gap-1 rounded-lg bg-neutral-100 p-1 dark:bg-neutral-800"
    >
        <button
            v-for="{ value, Icon } in visibleTabs"
            :key="value"
            :aria-label="t(`home.appearance.${value}`)"
            :aria-pressed="selectedAppearance === value"
            @click="updateAppearance(value)"
            :class="[
                'flex cursor-pointer items-center rounded-md px-3.5 py-1.5 transition-colors',
                compact && 'max-[319px]:px-2',
                selectedAppearance === value
                    ? 'bg-white shadow-xs dark:bg-neutral-700 dark:text-neutral-100'
                    : 'text-neutral-500 hover:bg-neutral-200/60 hover:text-black dark:text-neutral-400 dark:hover:bg-neutral-700/60',
            ]"
        >
            <component :is="Icon" class="-ml-1 h-4 w-4" />
            <span v-if="showLabel" class="ml-1.5 text-sm">{{
                t(`home.appearance.${value}`)
            }}</span>
        </button>
    </div>
</template>
