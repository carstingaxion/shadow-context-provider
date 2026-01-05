/**
 * Shadow Context Provider Block Registration
 *
 * Registers the Shadow Context Provider block with WordPress, defining its
 * edit and save functions along with associated metadata.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-registration/
 *
 * @package ShadowContextProvider
 * @since 0.1.0
 */

import { registerBlockType } from '@wordpress/blocks';

/**
 * Style imports
 *
 * Imports SCSS files that contain styles applied to both the frontend
 * and the editor. The webpack configuration processes these files.
 *
 * @see https://www.npmjs.com/package/@wordpress/scripts#using-css
 */
import './style.scss';

/**
 * Internal dependencies
 */
import Edit from './edit';
import save from './save';
import metadata from './block.json';

/**
 * Register the Shadow Context Provider block type
 *
 * This registration connects the block metadata with its edit and save
 * implementations. This is a dynamic block that uses render.php for
 * server-side rendering, but the save function preserves the InnerBlocks
 * template structure for the contextualized content.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-registration/
 */
registerBlockType( metadata.name, {
	/**
	 * Edit function for the block
	 *
	 * @see ./edit.js
	 */
	edit: Edit,

	/**
	 * Save function for the block
	 *
	 * @see ./save.js
	 */
	save,
} );