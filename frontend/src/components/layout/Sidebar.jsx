import { ChevronsLeft, ChevronsRight } from 'lucide-react'
import PropTypes from 'prop-types'
import { cn } from '../../lib/cn'

/**
 * @see 08_COMPONENT_LIBRARY.md §6. Rendered once inside AppShell - never
 * instantiated per-page. Fixed rail at `md` and above; becomes a scrim-backed
 * overlay below `md` (07_UI_DESIGN_SYSTEM.md §21), handled here via `mobileOpen`.
 */
export function Sidebar({ collapsed, onToggleCollapse, mobileOpen, onCloseMobile, children }) {
  return (
    <>
      {mobileOpen && (
        <button
          type="button"
          aria-label="Close navigation"
          onClick={onCloseMobile}
          className="fixed inset-0 z-20 bg-ink/40 md:hidden"
        />
      )}

      <nav
        aria-label="Primary"
        className={cn(
          'fixed inset-y-0 left-0 z-30 flex flex-col bg-ink transition-transform duration-200 md:translate-x-0',
          collapsed ? 'md:w-16' : 'md:w-60',
          mobileOpen ? 'w-60 translate-x-0' : 'w-60 -translate-x-full md:flex'
        )}
      >
        <div className="flex h-16 items-center justify-between px-md">
          {!collapsed && <span className="font-display font-semibold text-white">Hotel MS</span>}
          <button
            type="button"
            onClick={onToggleCollapse}
            aria-expanded={!collapsed}
            aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
            className="hidden rounded-md p-1 text-white/70 hover:bg-white/10 hover:text-white md:block"
          >
            {collapsed ? <ChevronsRight size={18} /> : <ChevronsLeft size={18} />}
          </button>
        </div>

        <div className="flex flex-1 flex-col gap-xs overflow-y-auto px-sm py-sm">{children}</div>
      </nav>
    </>
  )
}

Sidebar.propTypes = {
  collapsed: PropTypes.bool,
  onToggleCollapse: PropTypes.func.isRequired,
  mobileOpen: PropTypes.bool,
  onCloseMobile: PropTypes.func,
  children: PropTypes.node.isRequired,
}

Sidebar.defaultProps = {
  collapsed: false,
  mobileOpen: false,
}
