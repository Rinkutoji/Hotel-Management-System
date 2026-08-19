import axios from 'axios'
import { keysToCamelCase, keysToSnakeCase } from './caseConversion'

// 06_API_STANDARDS.md §4: Sanctum SPA (cookie + session) auth, not Bearer tokens.
// withCredentials is what makes the browser actually send the session cookie
// and read the XSRF-TOKEN cookie on cross-port requests during local dev.
export const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? 'http://localhost:8000',
  withCredentials: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest', // §4/§6 - tells Laravel this is an AJAX call
  },
})

// Outgoing: camelCase (how forms/components work, per 08_COMPONENT_LIBRARY.md §2)
// -> snake_case (the wire format 06_API_STANDARDS.md §6 requires). Skipped for
// FormData bodies (file uploads, §12 of the API doc) - those are already a flat
// field list, not a JSON object with keys to convert.
apiClient.interceptors.request.use((config) => {
  if (config.data && !(config.data instanceof FormData)) {
    config.data = keysToSnakeCase(config.data)
  }
  return config
})

// Incoming: snake_case (06_API_STANDARDS.md §3/§7's response envelope) -> camelCase.
// This is the single conversion point named in 09_CODING_STANDARDS.md §4.6 - it
// runs once, here, before any hook or component ever sees a response. Neither
// should ever perform this conversion themselves.
apiClient.interceptors.response.use(
  (response) => {
    response.data = keysToCamelCase(response.data)
    return response
  },
  (error) => {
    if (error.response?.data) {
      error.response.data = keysToCamelCase(error.response.data)
    }
    return Promise.reject(error)
  }
)

/**
 * Fetches the XSRF-TOKEN cookie Sanctum's SPA auth requires before login.
 * Call once, before the first state-changing request in a session - see the
 * flow documented in 06_API_STANDARDS.md §4.
 */
export function ensureCsrfCookie() {
  return apiClient.get('/sanctum/csrf-cookie')
}
