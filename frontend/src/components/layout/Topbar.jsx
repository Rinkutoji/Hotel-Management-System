import { Search } from 'lucide-react'
import PropTypes from 'prop-types'

/**
 * @see 08_COMPONENT_LIBRARY.md §6 - header landmark, sticky on scroll, search
 * collapses to icon-only below `md` per 07_UI_DESIGN_SYSTEM.md §21.
 */
export function Topbar({ title, onSearchChange, children }) {
  return (
    <header className="sticky top-0 z-10 flex h-16 items-center justify-between border-b border-hairline bg-fog px-base md:px-xl">
      <span className="font-display font-semibold text-ink">{title}</span>

      <div className="hidden flex-1 justify-center px-xl md:flex">
        <label className="relative w-full max-w-sm">
          <Search
            className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-stone"
            size={16}
          />
          <input
            type="search"
            placeholder="Search bookings, guests, rooms..."
            onChange={(event) => onSearchChange?.(event.target.value)}
            className="h-10 w-full rounded-md border border-hairline bg-white pl-9 pr-3 text-sm text-ink placeholder:text-stone focus:border-primary focus:shadow-focus focus:outline-none"
          />
        </label>
      </div>

      <div className="flex items-center gap-sm">{children}</div>
    </header>
  )
}

Topbar.propTypes = {
  title: PropTypes.string.isRequired,
  onSearchChange: PropTypes.func,
  children: PropTypes.node,
}
