import { onMounted, onUnmounted, ref } from 'vue';

interface Options {
  timeoutMinutes?: number;
  onIdle: () => void;
  events?: string[];
}

export function useIdleTimeout({
  timeoutMinutes = 15,
  onIdle,
  events = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'],
}: Options) {
  const timeoutMs = timeoutMinutes * 60 * 1000;
  let timer: ReturnType<typeof setTimeout> | null = null;
  const isIdle = ref(false);

  function resetTimer() {
    if (timer) clearTimeout(timer);
    if (isIdle.value) isIdle.value = false;
    timer = setTimeout(() => {
      isIdle.value = true;
      onIdle();
    }, timeoutMs);
  }

  function start() {
    resetTimer();
    events.forEach((event) =>
      window.addEventListener(event, resetTimer, { passive: true })
    );
  }

  function stop() {
    if (timer) clearTimeout(timer);
    events.forEach((event) =>
      window.removeEventListener(event, resetTimer)
    );
  }

  onMounted(start);
  onUnmounted(stop);

  return { isIdle, resetTimer, stop, start };
}