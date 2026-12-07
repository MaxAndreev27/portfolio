<script setup lang="ts">
import type { PrimitiveProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

interface Props extends PrimitiveProps {
    class?: HTMLAttributes['class']
}

const props = withDefaults(defineProps<Props>(), {
    as: 'h2',
})

</script>

<template>
    <component :is="as" :class="cn('gradient_text', props.class)">
        <slot />
    </component>
</template>

<style scoped>
.gradient_text {
    background: #7b46ed linear-gradient(
        -45deg,
        var(--gradient-text-start, #ee7752),
        var(--gradient-text-middle, #e73c7e),
        var(--gradient-text-end, #23a6d5),
        var(--gradient-text-last, #23d5ab)
    );
    background-size: 400% 300%;
    background-clip: text;
    -webkit-background-clip: text;
    color: transparent;
    -webkit-text-fill-color: transparent;
    animation: gradient 8s ease infinite;
}
@keyframes gradient {
    0% {
        background-position: 0 50%;
    }
    50% {
        background-position: 100% 50%;
    }
    100% {
        background-position: 0 50%;
    }
}
</style>
