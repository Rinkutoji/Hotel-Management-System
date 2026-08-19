import { clsx } from 'clsx'
import { twMerge } from 'tailwind-merge'

/**
 * Merges Tailwind class strings, resolving conflicts (e.g. a consumer-supplied
 * `p-4` correctly overriding a component's own default `p-2`) rather than
 * concatenating both onto the element. Used by every component built with
 * `cva` per 08_COMPONENT_LIBRARY.md §4 and 09_CODING_STANDARDS.md §5.2 —
 * this is the "tailwind-merge for consumer-supplied overrides" referenced there.
 *
 * @param {...(string|undefined|null|false)} inputs
 * @returns {string}
 */
export function cn(...inputs) {
  return twMerge(clsx(inputs))
}
