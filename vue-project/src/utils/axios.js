import axios from 'axios'

// Default API for Spring Boot services (through Gateway)
const api = axios.create({
  baseURL: import.meta.env.VITE_GATEWAY_URL,
  headers: {
    'Content-Type': 'application/json'
  }
})

// Separate API for Laravel Facture service
const factureApi = axios.create({
  baseURL: import.meta.env.VITE_FACTURE_URL,
  headers: {
    'Content-Type': 'application/json'
  }
})

// Add token automatically on every request for BOTH APIs
const addTokenInterceptor = config => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
}

api.interceptors.request.use(addTokenInterceptor)
factureApi.interceptors.request.use(addTokenInterceptor)

export default api
export { factureApi }
