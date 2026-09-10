import api from './index'

export const authApi = {
  login(data: { email: string; password: string }) {
    return api.post('/login', data)
  },

  register(data: any) {
    return api.post('/register', data)
  },

  logout() {
    return api.post('/logout')
  },

  getUser() {
    return api.get('/user')
  },
}