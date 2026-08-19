import { useState } from 'react'
import {
  BarChart3,
  BedDouble,
  CalendarCheck,
  CreditCard,
  LayoutDashboard,
  Menu,
  Settings,
  Users,
} from 'lucide-react'
import PropTypes from 'prop-types'
import { NavItem } from './NavItem'
import { Sidebar } from './Sidebar'
import { Topbar } from './Topbar'

// Placeholder nav wiring for this phase only - matches the module list and
// permission strings from 06_API_STANDARDS.md §5/§11, but real permission-based
// filtering (07_UI_DESIGN_SYSTEM.md §11: not rendered at all without the
// permission, not just hidden) is wired up once auth/RBAC exists. No business
// pages exist yet either - every route below points at a stub (see App.jsx).
const NAV_ITEMS = [
  { icon: LayoutDashboard, label: 'Dashboard', href: '/dashboard' },
  { icon: CalendarCheck, label: 'Bookings', href: '/bookings' },
  { icon: Users, label: 'Customers', href: '/customers' },
  { icon: BedDouble, label: 'Rooms', href: '/rooms' },
  { icon: CreditCard, label: 'Payments', href: '/payments' },
  { icon: BarChart3, label: 'Reports', href: '/reports' },
  { icon: Settings, label: 'Settings', href: '/settings' },
]

/**
 * The root authenticated-app frame - sidebar, top bar, content area, per
 * 08_COMPONENT_LIBRARY.md §6 / 07_UI_DESIGN_SYSTEM.md §10. Wraps every
 * authenticated route. Deliberately NOT used by the public review page
 * (06_API_STANDARDS.md §15.17), which has no sidebar, no nav, no logged-in
 * context to frame.
 */
export function AppShell({ pageTitle, children }) {
  const [collapsed, setCollapsed] = useState(false)
  const [mobileOpen, setMobileOpen] = useState(false)

  return (
    <div className="min-h-screen bg-fog">
      <a
        href="#main-content"
        className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-primary focus:px-md focus:py-sm focus:text-white"
      >
        Skip to main content
      </a>

      <Sidebar
        collapsed={collapsed}
        onToggleCollapse={() => setCollapsed((c) => !c)}
        mobileOpen={mobileOpen}
        onCloseMobile={() => setMobileOpen(false)}
      >
        {NAV_ITEMS.map((item) => (
          <NavItem key={item.href} {...item} />
        ))}
      </Sidebar>

      <div className={collapsed ? 'md:pl-16' : 'md:pl-60'}>
        <div className="flex h-16 items-center gap-sm border-b border-hairline bg-fog px-base md:hidden">
          <button
            type="button"
            aria-label="Open navigation"
            onClick={() => setMobileOpen(true)}
            className="rounded-md p-2 text-ink hover:bg-ink/5"
          >
            <Menu size={20} />
          </button>
        </div>

        <Topbar title={pageTitle} />

        <main id="main-content" role="main">
          {children}
        </main>
      </div>
    </div>
  )
}

AppShell.propTypes = {
  pageTitle: PropTypes.string.isRequired,
  children: PropTypes.node.isRequired,
}
