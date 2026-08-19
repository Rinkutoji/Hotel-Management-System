import PropTypes from 'prop-types'
import { NavLink } from 'react-router-dom'
import { cn } from '../../lib/cn'

/**
 * @see 08_COMPONENT_LIBRARY.md §7. `active` is derived from the router via
 * NavLink, not passed in manually. `permission` is accepted here to match the
 * documented prop shape; the actual role-based filtering (rendering nothing at
 * all when the current user lacks it, per 07_UI_DESIGN_SYSTEM.md §11) is wired
 * up once auth/permissions exist - foundation only this phase.
 */
export function NavItem({ icon: Icon, label, href }) {
  return (
    <NavLink
      to={href}
      className={({ isActive }) =>
        cn(
          'flex items-center gap-sm rounded-md px-md py-sm text-sm text-white/70 transition-colors hover:bg-white/10 hover:text-white',
          isActive && 'bg-white/10 text-white'
        )
      }
    >
      {({ isActive }) => (
        <>
          <Icon size={20} aria-hidden="true" />
          <span aria-current={isActive ? 'page' : undefined}>{label}</span>
        </>
      )}
    </NavLink>
  )
}

NavItem.propTypes = {
  icon: PropTypes.elementType.isRequired,
  label: PropTypes.string.isRequired,
  href: PropTypes.string.isRequired,
  permission: PropTypes.string,
}
