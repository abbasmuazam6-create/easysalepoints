<template>
  <div class="animate-pulse space-y-4">
    <div v-for="i in count" :key="i" class="rounded-lg bg-gray-200" :class="heightClasses[height]" />
  </div>
</template>

<script setup lang="ts">
type Height = 'sm' | 'md' | 'lg' | 'xl';

interface Props {
  count?: number;
  height?: Height;
}

withDefaults(defineProps<Props>(), {
  count: 3,
  height: 'md',
});

const heightClasses: Record<Height, string> = {
  sm: 'h-8',
  md: 'h-10',
  lg: 'h-12',
  xl: 'h-16',
};
</script>

