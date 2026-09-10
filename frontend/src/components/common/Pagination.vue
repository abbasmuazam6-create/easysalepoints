<template>
  <div v-if="totalPages > 1" class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-3 sm:px-6">
    <div class="flex flex-1 justify-between sm:hidden">
      <AppButton
        variant="secondary"
        size="sm"
        :disabled="currentPage <= 1"
        @click="goToPage(currentPage - 1)"
      >
        Previous
      </AppButton>
      <AppButton
        variant="secondary"
        size="sm"
        :disabled="currentPage >= totalPages"
        @click="goToPage(currentPage + 1)"
      >
        Next
      </AppButton>
    </div>
    
    <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
      <div>
        <p class="text-sm text-gray-700">
          Showing
          <span class="font-medium">{{ firstItem }}</span>
          to
          <span class="font-medium">{{ lastItem }}</span>
          of
          <span class="font-medium">{{ total }}</span>
          results
        </p>
      </div>
      
      <div>
        <nav class="isolate inline-flex -space-x-px rounded-md shadow-sm" aria-label="Pagination">
          <!-- Previous -->
          <button
            class="relative inline-flex items-center rounded-l-md px-2 py-2 text-gray-400 ring-1 ring-inset ring-gray-300 hover:bg-gray-50 focus:z-20 focus:outline-offset-0"
            :disabled="currentPage <= 1"
            @click="goToPage(currentPage - 1)"
          >
            <span class="sr-only">Previous</span>
            <font-awesome-icon icon="fa-solid fa-chevron-left" class="h-4 w-4" />
          </button>

          <!-- Page Numbers -->
          <button
            v-for="page in pageNumbers"
            :key="page"
            class="relative inline-flex items-center px-4 py-2 text-sm font-semibold ring-1 ring-inset ring-gray-300 focus:z-20 focus:outline-offset-0"
            :class="[
              page === currentPage
                ? 'z-10 bg-emerald-600 text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600'
                : 'text-gray-900 hover:bg-gray-50'
            ]"
            @click="page !== -1 ? goToPage(page) : null"
          >
            <span v-if="page === -1">...</span>
            <span v-else>{{ page }}</span>
          </button>

          <!-- Next -->
          <button
            class="relative inline-flex items-center rounded-r-md px-2 py-2 text-gray-400 ring-1 ring-inset ring-gray-300 hover:bg-gray-50 focus:z-20 focus:outline-offset-0"
            :disabled="currentPage >= totalPages"
            @click="goToPage(currentPage + 1)"
          >
            <span class="sr-only">Next</span>
            <font-awesome-icon icon="fa-solid fa-chevron-right" class="h-4 w-4" />
          </button>
        </nav>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import AppButton from './AppButton.vue';

interface Props {
  currentPage: number;
  totalPages: number;
  total: number;
  perPage: number;
}

const props = defineProps<Props>();

const emit = defineEmits<{
  (e: 'update:currentPage', page: number): void;
  (e: 'change', page: number): void;
}>();

const firstItem = computed(() => (props.currentPage - 1) * props.perPage + 1);
const lastItem = computed(() => Math.min(props.currentPage * props.perPage, props.total));

const pageNumbers = computed(() => {
  const pages: number[] = [];
  const total = props.totalPages;
  const current = props.currentPage;
  const delta = 2;

  for (let i = 1; i <= total; i++) {
    if (i === 1 || i === total || (i >= current - delta && i <= current + delta)) {
      pages.push(i);
    } else if (pages[pages.length - 1] !== -1) {
      pages.push(-1);
    }
  }
  return pages;
});

const goToPage = (page: number) => {
  if (page >= 1 && page <= props.totalPages && page !== props.currentPage) {
    emit('update:currentPage', page);
    emit('change', page);
  }
};
</script>

