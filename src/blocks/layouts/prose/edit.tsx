import { __ } from '@wordpress/i18n';

import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';

import bindFields from '../../../utils/bindFields';

import Sidebar from '../../../components/Sidebar';
import SelectInput from '../../../components/SelectInput';

import { TEMPLATE } from './template';

type Attributes = {
	palette: string;
};

type Props = {
	attributes: Attributes;
	setAttributes: ( attributes: Partial< Attributes > ) => void;
};

// Values match the `palette` enum in block.json and the allowlist in render.php.
const PALETTE_CLASSES: Record< string, string > = {
	default: '',
	secondary: 'jmc-palette--secondary',
	inverse: 'jmc-palette--inverse',
};

const ALLOWED_BLOCKS = [ 'jmc/heading', 'jmc/paragraph', 'jmc/list' ];

export default function Edit( { attributes, setAttributes }: Props ) {
	const bind = bindFields( attributes, setAttributes );

	const { palette } = attributes;

	const blockProps = useBlockProps( {
		className: [ 'jmc-section', 'jmc-prose', PALETTE_CLASSES[ palette ] ]
			.filter( Boolean )
			.join( ' ' ),
	} );

	const innerBlocksProps = useInnerBlocksProps(
		{
			className: 'jmc-section__column jmc-prose__content',
		},
		{
			allowedBlocks: ALLOWED_BLOCKS,
			template: TEMPLATE,
			templateLock: false,
		}
	);

	return (
		<>
			<Sidebar>
				<Sidebar.Section
					title={ __( 'Palette Settings', 'jmc-theme' ) }
				>
					<SelectInput
						{ ...bind.select( 'palette' ) }
						type="palette"
					/>
				</Sidebar.Section>
			</Sidebar>

			<section { ...blockProps }>
				<div className="jmc-section__container">
					<div { ...innerBlocksProps } />
				</div>
			</section>
		</>
	);
}
