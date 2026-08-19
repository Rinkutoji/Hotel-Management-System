import { Navigate, Route, Routes, useLocation } from 'react-router-dom'
import { AppShell } from './components/layout/AppShell'
import { PagePlaceholder } from './pages/PagePlaceholder'

// One route per nav item in AppShell.jsx, matching the module list in
// 06_API_STANDARDS.md. All placeholders for now - see 10_DEVELOPMENT_ROADMAP.md
// for when each module actually gets built. Route-based code splitting
// (07_UI_DESIGN_SYSTEM.md's performance goals, 09_CODING_STANDARDS.md §4.9)
// is straightforward to add here later via React.lazy once these are real
// page modules instead of one shared placeholder.
const ROUTES = [
  { path: '/dashboard', title: 'Dashboard' },
  { path: '/bookings', title: 'Bookings' },
  { path: '/customers', title: 'Customers' },
  { path: '/rooms', title: 'Rooms' },
  { path: '/payments', title: 'Payments' },
  { path: '/reports', title: 'Reports' },
  { path: '/settings', title: 'Settings' },
]

function AppRoutes() {
  const location = useLocation()
  const current = ROUTES.find((r) => r.path === location.pathname) ?? ROUTES[0]

  return (
    <AppShell pageTitle={current.title}>
      <Routes>
        <Route path="/" element={<Navigate to="/dashboard" replace />} />
        {ROUTES.map((route) => (
          <Route
            key={route.path}
            path={route.path}
            element={<PagePlaceholder title={route.title} />}
          />
        ))}
      </Routes>
    </AppShell>
  )
}

export default function App() {
  return <AppRoutes />
}
