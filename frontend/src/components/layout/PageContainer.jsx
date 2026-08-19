import PropTypes from 'prop-types'
import { cn } from '../../lib/cn'

const maxWidthClass = {
  default: 'max-w-content',
  wide: 'max-w-content',
  full: 'max-w-none',
}

/**
 * Applies the content padding and width-cap rules in one place, per
 * 07_UI_DESIGN_SYSTEM.md §9, so no page hand-codes its own container spacing.
 *
 * @see 08_COMPONENT_LIBRARY.md §6
 */
export function PageContainer({ children, maxWidth = 'default', className }) {
  return (
    <div className={cn('px-base py-base md:px-xl md:py-xl', maxWidthClass[maxWidth], className)}>
      {children}
    </div>
  )
}

PageContainer.propTypes = {
  children: PropTypes.node.isRequired,
  maxWidth: PropTypes.oneOf(['default', 'wide', 'full']),
  className: PropTypes.string,
}
