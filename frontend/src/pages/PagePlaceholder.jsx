import PropTypes from 'prop-types'
import { PageContainer } from '../components/layout/PageContainer'
import { PageHeader } from '../components/layout/PageHeader'

/**
 * Placeholder only - real module pages are built in later phases, per the
 * roadmap in 10_DEVELOPMENT_ROADMAP.md. This exists purely so the routing
 * structure (App.jsx) has somewhere real to point, and so PageHeader/
 * PageContainer are exercised by an actual route during this phase.
 */
export function PagePlaceholder({ title }) {
  return (
    <PageContainer>
      <PageHeader
        title={title}
        description="This module is not built yet - foundation phase only."
      />
      <div className="rounded-md border border-dashed border-hairline bg-white p-xl text-center text-stone">
        {title} will be implemented in a later phase.
      </div>
    </PageContainer>
  )
}

PagePlaceholder.propTypes = {
  title: PropTypes.string.isRequired,
}
