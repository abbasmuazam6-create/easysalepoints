import { computed } from 'vue';
import { useAuthStore } from '@/stores/auth';
import { useShopStore } from '@/stores/shop';

/**
 * One place to ask "may the current user do X in the selected shop?".
 * Super admin may do everything; everyone else gets the permissions of their
 * role in the selected shop. Reactive: when the user object is refreshed
 * (see authStore.refreshUser), everything using can() updates by itself.
 */
export function usePermissions() {
  const auth = useAuthStore();
  const shops = useShopStore();

  const slugs = computed<Set<string>>(() => {
    const assignment = auth.user?.shop_assignments?.find((a: any) => a.shop_id === shops.currentShopId);
    if (!assignment || assignment.is_active === false) return new Set();
    return new Set((assignment.role?.permissions || []).map((p: any) => (typeof p === 'string' ? p : p.slug)));
  });

  const can = (slug: string) => auth.isSuperAdmin || slugs.value.has(slug);
  const canAny = (list: string[]) => auth.isSuperAdmin || list.some((s) => slugs.value.has(s));

  return { can, canAny, isSuperAdmin: computed(() => auth.isSuperAdmin) };
}

/** True while the page's root element is on screen (inactive tabs are hidden with v-show). */
export function isOnScreen(el: HTMLElement | null | undefined): boolean {
  return document.visibilityState === 'visible' && !!el && el.offsetParent !== null;
}
