<template>
  <div class="iu">
    <div class="iu-preview" :class="{ 'iu-round': round }">
      <img v-if="preview" :src="preview" alt="" @error="broken = true" v-show="!broken" />
      <font-awesome-icon v-if="!preview || broken" :icon="round ? 'fa-solid fa-user' : 'fa-solid fa-image'" class="iu-placeholder" />
    </div>
    <div class="iu-actions">
      <button type="button" class="iu-btn" @click="fileInput?.click()">
        <font-awesome-icon icon="fa-solid fa-upload" /> {{ preview ? 'Change' : 'Upload' }}
      </button>
      <button type="button" class="iu-btn" title="Take a photo (phone / tablet)" @click="cameraInput?.click()">
        <font-awesome-icon icon="fa-solid fa-camera" /> Camera
      </button>
      <button v-if="file" type="button" class="iu-btn iu-btn-x" @click="clear">
        <font-awesome-icon icon="fa-solid fa-xmark" />
      </button>
      <div class="iu-hint">{{ hint || 'JPG, PNG or WebP. Large photos are made smaller automatically.' }}</div>
    </div>
    <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" class="iu-hidden" @change="onPick" />
    <input ref="cameraInput" type="file" accept="image/*" capture="environment" class="iu-hidden" @change="onPick" />
  </div>
</template>

<script setup lang="ts">
/**
 * Reusable image picker: upload or camera, preview, and automatic
 * resize/compress on the device before upload (max side 1280px).
 * v-model is the File to upload (null = no new image).
 */
import { ref, computed, watch } from 'vue';

const props = withDefaults(defineProps<{
  modelValue: File | null;
  currentUrl?: string | null;
  round?: boolean;
  hint?: string;
  maxSide?: number;
  maxMb?: number;
}>(), { currentUrl: null, round: false, maxSide: 1280, maxMb: 3 });

const emit = defineEmits<{
  (e: 'update:modelValue', v: File | null): void;
  (e: 'error', message: string): void;
}>();

const fileInput = ref<HTMLInputElement | null>(null);
const cameraInput = ref<HTMLInputElement | null>(null);
const localUrl = ref<string | null>(null);
const broken = ref(false);
const file = computed(() => props.modelValue);
const preview = computed(() => localUrl.value || props.currentUrl || null);

watch(() => props.currentUrl, () => (broken.value = false));
watch(() => props.modelValue, (v) => {
  if (!v && localUrl.value) {
    URL.revokeObjectURL(localUrl.value);
    localUrl.value = null;
  }
});

async function compress(f: File): Promise<File> {
  if (!/^image\//.test(f.type)) return f;
  try {
    const bitmap = await createImageBitmap(f);
    const scale = Math.min(1, props.maxSide / Math.max(bitmap.width, bitmap.height));
    if (scale >= 1 && f.size <= props.maxMb * 1024 * 1024 * 0.6) return f; // already small
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas.getContext('2d')?.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    const blob: Blob | null = await new Promise((res) => canvas.toBlob(res, 'image/jpeg', 0.82));
    if (!blob) return f;
    return new File([blob], f.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
  } catch {
    return f; // old browser: upload as is
  }
}

async function onPick(e: Event) {
  const input = e.target as HTMLInputElement;
  const picked = input.files?.[0];
  input.value = '';
  if (!picked) return;
  const out = await compress(picked);
  if (out.size > props.maxMb * 1024 * 1024) {
    emit('error', `Photo is larger than ${props.maxMb} MB`);
    return;
  }
  if (localUrl.value) URL.revokeObjectURL(localUrl.value);
  localUrl.value = URL.createObjectURL(out);
  broken.value = false;
  emit('update:modelValue', out);
}

function clear() {
  emit('update:modelValue', null);
}
</script>

<style scoped>
.iu { display: flex; gap: 12px; align-items: center; }
.iu-preview { width: 72px; height: 72px; border-radius: 10px; background: #f3f4f6; border: 1px dashed #d1d5db; overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.iu-preview.iu-round { border-radius: 999px; }
.iu-preview img { width: 100%; height: 100%; object-fit: cover; }
.iu-placeholder { color: #9ca3af; font-size: 22px; }
.iu-actions { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
.iu-btn { display: inline-flex; gap: 5px; align-items: center; padding: 5px 10px; font-size: 12px; font-weight: 600; border-radius: 6px; border: 1px solid #bbf7d0; background: #f0fdf4; color: #065f46; cursor: pointer; }
.iu-btn:hover { background: #dcfce7; }
.iu-btn-x { border-color: #fecaca; background: #fef2f2; color: #b91c1c; }
.iu-hint { width: 100%; font-size: 11px; color: #9ca3af; }
.iu-hidden { display: none; }
</style>
