/**
 * Shadow Context Provider Block Save Component
 *
 * @package ShadowContextProvider
 * @since 0.1.0
 */

import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';

/**
 * Save function - preserves InnerBlocks structure with zero visual footprint.
 *
 * @return {JSX.Element} Saved block markup.
 */
export default function save() {
	/** @type {Object} */
	const blockProps = useBlockProps.save( {
		className: 'shadow-context-provider',
	} );

	/** @type {Object} */
	const innerBlocksProps = useInnerBlocksProps.save( {
		className: 'shadow-context-provider__inner',
	} );

	return (
		<div { ...blockProps }>
			<div { ...innerBlocksProps } />
		</div>
	);
}