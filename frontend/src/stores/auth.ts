import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { authApi } from '@/api/auth';

export const useAuthStore = defineStore('auth', () => {
    const user = ref<any>(null);
    const token = ref<string | null>(localStorage.getItem('token'));
    const isAuthenticated = ref(false);
    const loading = ref(false);
    const checked = ref(false);

    // ✅ Role checks
    const isSuperAdmin = computed(() => {
        return user.value?.roles?.includes('super_admin') || false;
    });

    const isExecutive = computed(() => {
        return user.value?.roles?.includes('executive') || false;
    });

    const isRegular = computed(() => {
        return user.value?.roles?.includes('regular') || false;
    });

    // ✅ Admin Panel: Only Super Admin
    const canSeeAdminPanel = computed(() => {
        return isSuperAdmin.value;
    });

    // ✅ Assigned shop IDs (for Executive/Regular users)
    const assignedShopIds = computed(() => {
        return user.value?.assigned_shop_ids || [];
    });

    // ✅ Generic role check
    const hasRole = (roleSlug: string) => {
        return user.value?.roles?.includes(roleSlug) || false;
    };

    // ✅ Check if user has access to a specific shop
    const canAccessShop = (shopId: number) => {
        if (isSuperAdmin.value) return true;
        return assignedShopIds.value.includes(shopId);
    };

    async function checkAuth() {
        if (checked.value) {
            return;
        }

        if (!token.value) {
            isAuthenticated.value = false;
            user.value = null;
            checked.value = true;
            localStorage.removeItem('isSuperAdmin');
            localStorage.removeItem('isExecutive');
            localStorage.removeItem('assignedShopIds');
            return;
        }

        loading.value = true;
        try {
            const response = await authApi.getUser();

            if (response.data.success) {
                user.value = response.data.data;
                isAuthenticated.value = true;
                checked.value = true;

                // ✅ Check roles
                const isSA = user.value?.roles?.includes('super_admin') || false;
                const isExec = user.value?.roles?.includes('executive') || false;
                
                localStorage.setItem('isSuperAdmin', String(isSA));
                localStorage.setItem('isExecutive', String(isExec));

                // ✅ Save assigned shop IDs
                const assignedIds = user.value?.assigned_shop_ids || [];
                localStorage.setItem('assignedShopIds', JSON.stringify(assignedIds));
                

                try {
                    const { useShopStore } = await import('./shop');
                    const shopStore = useShopStore();
                    if (!shopStore.fetched) {
                        await shopStore.fetchShops();
                    }
                } catch (err) {
                    console.warn('⚠️ Could not load shops:', err);
                }
            } else {
                logout();
            }
        } catch (error: any) {
            console.error('❌ Auth check failed:', error);
            if (error.response?.status === 401) {
                logout();
            }
        } finally {
            loading.value = false;
        }
    }

    async function login(credentials: { email: string; password: string }) {
        loading.value = true;
        try {

            const response = await authApi.login(credentials);

            if (response.data.success) {
                token.value = response.data.data.token;
                localStorage.setItem('token', token.value);

                user.value = response.data.data.user;
                isAuthenticated.value = true;
                checked.value = true;

                // ✅ Check roles
                const isSA = user.value?.roles?.includes('super_admin') || false;
                const isExec = user.value?.roles?.includes('executive') || false;
                
                localStorage.setItem('isSuperAdmin', String(isSA));
                localStorage.setItem('isExecutive', String(isExec));

                // ✅ Save assigned shop IDs
                const assignedIds = user.value?.assigned_shop_ids || [];
                localStorage.setItem('assignedShopIds', JSON.stringify(assignedIds));
                

                try {
                    const { useShopStore } = await import('./shop');
                    const shopStore = useShopStore();
                    await shopStore.fetchShops(true);
                } catch (err) {
                    console.warn('⚠️ Could not load shops:', err);
                }

                return { success: true, data: response.data };
            }
            return { success: false, message: response.data.message };
        } catch (error: any) {
            console.error('❌ Login error:', error);
            if (error.response?.status === 422) {
                const errors = error.response.data?.errors || {};
                const firstError = Object.values(errors).flat()[0] || 'Validation failed';
                return { success: false, message: firstError };
            }
            return {
                success: false,
                message: error.response?.data?.message || 'Login failed'
            };
        } finally {
            loading.value = false;
        }
    }

    function logout() {
        token.value = null;
        localStorage.removeItem('token');
        localStorage.removeItem('currentShopId');
        localStorage.removeItem('isSuperAdmin');
        localStorage.removeItem('isExecutive');
        localStorage.removeItem('assignedShopIds');
        user.value = null;
        isAuthenticated.value = false;
        checked.value = false;
    }

    return {
        user,
        token,
        isAuthenticated,
        loading,
        checked,
        isSuperAdmin,
        isExecutive,
        isRegular,
        canSeeAdminPanel,
        assignedShopIds,
        hasRole,
        canAccessShop,
        checkAuth,
        login,
        logout,
    };
});