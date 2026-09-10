import { useAuthStore } from '@/stores/auth'

export function requireAuth(to: any, from: any, next: any) {
  const authStore = useAuthStore()
  authStore.checkAuth()
  
  if (!authStore.isAuthenticated) {
    next('/login')
  } else {
    next()
  }
}

export function requireGuest(to: any, from: any, next: any) {
  const authStore = useAuthStore()
  authStore.checkAuth()
  
  if (authStore.isAuthenticated) {
    next('/')
  } else {
    next()
  }
}