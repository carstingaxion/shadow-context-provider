/**
 * Shadow Context Provider Block Editor Component
 *
 * @since 0.1.0
 * @package ShadowContextProvider
 */

import { __ } from '@wordpress/i18n';
import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { useSelect } from '@wordpress/data';
import { Notice } from '@wordpress/components';
import './editor.scss';

/**
 * Edit function - renders a transparent container with InnerBlocks.
 *
 * @param {Object} props Block properties.
 * @param {Object} props.context Block context.
 * @return {JSX.Element} Element to render in the editor.
 */
export default function Edit( { context } ) {
	/** @type {Object} */
	const blockProps = useBlockProps( {
		className: 'shadow-context-provider',
	} );

	/** @type {Object} */
	const innerBlocksProps = useInnerBlocksProps(
		{
			className: 'shadow-context-provider__content',
		},
		{
			template: [
				[
					'core/paragraph',
					{
						placeholder: __(
							'Add query blocks here to inherit shadow context...',
							'shadow-context-provider'
						),
					},
				],
			],
			templateInsertUpdatesSelection: true,
		}
	);

	/** @type {boolean} */
	const isSupported = useSelect(
		( select ) => {
			const { getCurrentPostType } = select( 'core/editor' ) || {};

			// Check if we're in a post context
			if ( context?.postId && getCurrentPostType ) {
				const postType = getCurrentPostType();
				const postTypeObject =
					select( 'core' )?.getPostType?.( postType );

				if ( postTypeObject?.supports?.shadow_context ) {
					return true;
				}
			}

			// Check if we're in a term context
			// We need to verify the taxonomy is configured in at least one post type
			if ( context?.termId && context?.taxonomy ) {
				const allPostTypes = select( 'core' )?.getPostTypes?.( {
					per_page: -1,
				} );

				if ( ! allPostTypes ) {
					return false;
				}

				// Check if any post type has shadow_context support for this taxonomy
				const hasSupport = allPostTypes.some( ( postType ) => {
					if ( ! postType?.supports?.shadow_context ) {
						return false;
					}

					// Check if this post type's shadow_context includes our taxonomy
					const shadowConfig = postType.supports.shadow_context;
					return (
						typeof shadowConfig === 'object' &&
						context.taxonomy in shadowConfig
					);
				} );

				return hasSupport;
			}

			return false;
		},
		[ context?.postId, context?.termId, context?.taxonomy ]
	);

	return (
		<div { ...blockProps }>
			<div className="shadow-context-provider__header">
				<div className="shadow-context-provider__label">
					{ __( 'Shadow Context', 'shadow-context-provider' ) }
				</div>
			</div>
			{ ! isSupported && (
				<Notice
					status="warning"
					isDismissible={ false }
					className="shadow-context-provider__notice"
				>
					{ context?.termId
						? __(
								'This taxonomy is not configured in any post type shadow context support. The block will not provide any context to nested blocks.',
								'shadow-context-provider'
						  )
						: __(
								'This post type does not have shadow context support configured. The block will not provide any context to nested blocks.',
								'shadow-context-provider'
						  ) }
				</Notice>
			) }
			<div { ...innerBlocksProps } />
		</div>
	);
}