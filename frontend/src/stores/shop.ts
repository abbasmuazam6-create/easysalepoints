import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/api';
import { useAuthStore } from './auth';

export interface Shop {
    id: number;
    name: string;
    slug: string;
    email: string;
    phone: string;
    address: string;
    logo: string | null;
    shop_type_id: number;
    is_active: boolean;
    business_type?: string;
    shop_type?: {
        id: number;
        name: string;
        slug: string;
    };
}

export const useShopStore = defineStore('shop', () => {
    const shops = ref<Shop[]>([]);
    const currentShopId = ref<number | null>(null);
    const loading = ref(false);
    const error = ref<string | null>(null);
    const fetched = ref(false);
    const searchQuery = ref('');

    // ✅ Get auth store
    const auth = useAuthStore();

    // ✅ Current shop
    const currentShop = computed(() => {
        return shops.value.find(s => s.id === currentShopId.value) || null;
    });

// frontend/src/stores/shop.ts

// ✅ Full logo URL (for PDFs and display)
const shopLogoUrl = computed(() => {
    const logo = currentShop.value?.logo;
    if (!logo) return '';
    
    // If already a full URL or base64, return as is
    if (logo.startsWith('http') || logo.startsWith('data:')) {
        return logo;
    }

    
    
    // ✅ Remove /api from the base URL for storage paths
    const apiBaseUrl = import.meta.env.VITE_API_URL || 'http://localhost:8000/api';
    const baseUrl = apiBaseUrl.replace('/api', '');
    return `${baseUrl}/storage/${logo}`;
});

const currentShopRole = computed(() => {
    const user = auth.user;
    if (!user || !currentShopId.value) return null;
    
    if (auth.isSuperAdmin) return 'super_admin';
    
    const shopAssignment = user.shop_assignments?.find(
        (assignment: any) => assignment.shop_id === currentShopId.value
    );
    
    const role = shopAssignment?.role?.slug || null;
    
    // ✅ DEBUG - Remove after testing
    console.log('🔍 currentShopRole debug:', {
        userId: user.id,
        shopId: currentShopId.value,
        shopAssignments: user.shop_assignments,
        foundAssignment: shopAssignment,
        role: role
    });
    
    return role;
});

const currentShopName = computed(() => {
        return currentShop.value?.name || 'Select Shop';
    });

    const currentShopType = computed(() => {
        return currentShop.value?.shop_type?.slug || 'retail';
    });

    const currentShopTypeName = computed(() => {
        return currentShop.value?.shop_type?.name || 'Retail';
    });

    // ✅ All active shops
    const activeShops = computed(() => {
        return shops.value.filter(s => s.is_active);
    });

    // ✅ Available shops based on role
    const availableShops = computed(() => {
        // Super Admin: All shops
        if (auth.isSuperAdmin) {
            return activeShops.value;
        }

        // Executive or Regular: Assigned shops only
        if (auth.isExecutive || auth.isRegular) {
            const assignedIds = auth.assignedShopIds || [];
            return activeShops.value.filter(shop => assignedIds.includes(shop.id));
        }

        // Fallback: No shops
        return [];
    });

    // ✅ Filtered shops (for search)
    const filteredShops = computed(() => {
        let shopsToFilter = availableShops.value;
        
        if (!searchQuery.value.trim()) {
            return shopsToFilter;
        }
        
        const query = searchQuery.value.toLowerCase().trim();
        return shopsToFilter.filter(shop =>
            shop.name.toLowerCase().includes(query) ||
            shop.slug?.toLowerCase().includes(query) ||
            shop.shop_type?.name?.toLowerCase().includes(query) ||
            shop.business_type?.toLowerCase().includes(query)
        );
    });

    const hasShops = computed(() => {
        return availableShops.value.length > 0;
    });

    async function fetchShops(force = false) {
        if (loading.value) return;
        if (fetched.value && !force) {
            return;
        }

        loading.value = true;
        error.value = null;
        try {
            const response = await api.get('/shops');

            if (response.data.success) {
                shops.value = response.data.data || [];
                fetched.value = true;

                const savedShopId = localStorage.getItem('currentShopId');
                const isSuperAdmin = localStorage.getItem('isSuperAdmin') === 'true';
                const assignedIds = JSON.parse(localStorage.getItem('assignedShopIds') || '[]');


                // ✅ Determine which shops the user can see
                let visibleShops = shops.value;
                if (!isSuperAdmin && assignedIds.length > 0) {
                    visibleShops = shops.value.filter(s => assignedIds.includes(s.id));
                }

                // ✅ Set current shop
                if (savedShopId && visibleShops.some(s => s.id === parseInt(savedShopId))) {
                    currentShopId.value = parseInt(savedShopId);
                } else if (visibleShops.length > 0) {
                    const firstActive = visibleShops.find(s => s.is_active);
                    currentShopId.value = firstActive?.id || visibleShops[0]?.id;
                } else {
                    currentShopId.value = null;
                }

                if (currentShopId.value) {
                    localStorage.setItem('currentShopId', String(currentShopId.value));
                }

            }
        } catch (err: any) {
            console.error('❌ Failed to fetch shops:', err);
            shops.value = [];
            error.value = err.message || 'Failed to fetch shops';
        } finally {
            loading.value = false;
        }
    }

    function switchShop(shopId: number) {
        // ✅ Check if user has access to this shop
        const hasAccess = availableShops.value.some(s => s.id === shopId);
        if (!hasAccess) {
            console.error('❌ You do not have access to this shop');
            return false;
        }

        const shop = shops.value.find(s => s.id === shopId);
        if (!shop) {
            return false;
        }

        if (!shop.is_active) {
            return false;
        }

        currentShopId.value = shopId;
        localStorage.setItem('currentShopId', String(shopId));

        // ✅ Reload so every store/component re-fetches under the new X-Shop-Id header
        window.location.reload();
        return true;
    }

    function getCurrentShopId(): number | null {
        return currentShopId.value;
    }

    function getShopById(id: number): Shop | undefined {
        return shops.value.find(s => s.id === id);
    }

    function setSearchQuery(query: string) {
        searchQuery.value = query;
    }

    function reset() {
        shops.value = [];
        currentShopId.value = null;
        loading.value = false;
        error.value = null;
        fetched.value = false;
        searchQuery.value = '';
        localStorage.removeItem('currentShopId');
    }

    return {
        shops,
        currentShopId,
        loading,
        error,
        fetched,
        searchQuery,
        currentShop,
        currentShopName,
        currentShopType,
        currentShopTypeName,
        shopLogoUrl, // ✅ ADD THIS
        currentShopRole,
        activeShops,
        availableShops,
        filteredShops,
        hasShops,
        fetchShops,
        switchShop,
        getCurrentShopId,
        getShopById,
        setSearchQuery,
        reset,
    };
});