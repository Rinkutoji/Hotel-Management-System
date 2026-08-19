/**
 * Converts a single camelCase string to snake_case.
 * @param {string} str
 * @returns {string}
 */
function toSnake(str) {
  return str.replace(/[A-Z]/g, (char) => `_${char.toLowerCase()}`)
}

/**
 * The reverse of keysToCamelCase, for the outgoing side of the same boundary:
 * request bodies are written in camelCase by forms/components, and converted
 * to the snake_case wire format 06_API_STANDARDS.md §6 requires, in the same
 * single place, before axios ever sends them.
 *
 * @param {*} input
 * @returns {*}
 */
export function keysToSnakeCase(input) {
  if (Array.isArray(input)) {
    return input.map(keysToSnakeCase)
  }

  if (input !== null && typeof input === 'object' && input.constructor === Object) {
    return Object.fromEntries(
      Object.entries(input).map(([key, value]) => [toSnake(key), keysToSnakeCase(value)])
    )
  }

  return input
}

/**
 * Converts a single snake_case string to camelCase.
 * @param {string} str
 * @returns {string}
 */
function toCamel(str) {
  return str.replace(/_([a-z0-9])/g, (_, char) => char.toUpperCase())
}

/**
 * Recursively converts every object key from snake_case to camelCase.
 * Arrays are walked; primitives are returned as-is; plain objects have their
 * keys converted and their values recursed into.
 *
 * This is the single conversion point referenced in 09_CODING_STANDARDS.md
 * §4.6: 06_API_STANDARDS.md §3 fixes snake_case as the wire format,
 * 08_COMPONENT_LIBRARY.md §2 fixes camelCase as the prop convention, and this
 * function is where the two meet. It runs once, here, inside the API client's
 * response interceptor (see apiClient.js) — no hook and no component ever
 * performs this conversion itself.
 *
 * @param {*} input
 * @returns {*}
 */
export function keysToCamelCase(input) {
  if (Array.isArray(input)) {
    return input.map(keysToCamelCase)
  }

  if (input !== null && typeof input === 'object' && input.constructor === Object) {
    return Object.fromEntries(
      Object.entries(input).map(([key, value]) => [toCamel(key), keysToCamelCase(value)])
    )
  }

  return input
}
