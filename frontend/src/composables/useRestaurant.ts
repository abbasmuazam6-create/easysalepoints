import { ref } from 'vue';
import { restaurantApi, mediaUrl, type RestaurantSettings, type RestaurantShopInfo } from '@/api/restaurant';

// Shared, cached per page load (switching shops reloads the page)
const settings = ref<RestaurantSettings | null>(null);
const shop = ref<RestaurantShopInfo | null>(null);
const menuIsEmpty = ref(false);
const loading = ref(false);
let pending: Promise<void> | null = null;

export function useRestaurant() {
  async function loadSettings(force = false): Promise<void> {
    if (settings.value && !force) return;
    if (pending && !force) return pending;
    loading.value = true;
    pending = restaurantApi
      .getSettings()
      .then((res) => {
        const d = res.data?.data || {};
        settings.value = d.settings;
        shop.value = d.shop;
        menuIsEmpty.value = !!d.menu_is_empty;
      })
      .finally(() => {
        loading.value = false;
        pending = null;
      });
    return pending;
  }

  const logoUrl = () => mediaUrl(shop.value?.logo_url);

  return { settings, shop, menuIsEmpty, loading, loadSettings, logoUrl };
}
