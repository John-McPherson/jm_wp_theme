import { registerBlockType } from '@wordpress/blocks';
import Edit from './edit';
import metadata from './block.json';
import './style.scss';

type Attributes = {
	text?: string;
};

registerBlockType( metadata.name, {
	...metadata,
	edit: Edit,
	save: () => null,
	// Backspace at the start of a paragraph joins it onto the one before.
	merge: ( attributes: Attributes, attributesToMerge: Attributes ) => ( {
		text: ( attributes.text ?? '' ) + ( attributesToMerge.text ?? '' ),
	} ),
} as any );
