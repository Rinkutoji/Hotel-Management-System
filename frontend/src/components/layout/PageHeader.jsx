import PropTypes from 'prop-types'

/**
 * Exactly one per page, per 08_COMPONENT_LIBRARY.md §6 - this is what enforces
 * "one H1 per page" (07_UI_DESIGN_SYSTEM.md §4) without relying on every page
 * author remembering the rule themselves.
 */
export function PageHeader({ title, description, actions }) {
  return (
    <div className="flex flex-col gap-base pb-lg md:flex-row md:items-start md:justify-between">
      <div>
        <h1 className="text-2xl leading-8">{title}</h1>
        {description ? <p className="mt-xs text-stone">{description}</p> : null}
      </div>
      {actions ? <div className="flex shrink-0 items-center gap-sm">{actions}</div> : null}
    </div>
  )
}

PageHeader.propTypes = {
  title: PropTypes.string.isRequired,
  description: PropTypes.string,
  actions: PropTypes.node,
}
