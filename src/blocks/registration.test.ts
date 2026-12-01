/// <reference types="vite/client" />
import { registerBlockType } from '@wordpress/blocks';
import { beforeAll, describe, expect, it, vi } from 'vitest';

import { InnerBlocks } from '@wordpress/block-editor';

import WhatsAppIcon from '../components/WhatsAppIcon';
import blocksPhp from '../../inc/blocks.php?raw';

vi.mock( '@wordpress/blocks', () => ( { registerBlockType: vi.fn() } ) );
// Loading the editors only; they are not rendered here.
vi.mock(
	'@wordpress/block-editor',
	() => import( '../../tests/unit/mocks/block-editor' )
);
vi.mock( '@wordpress/core-data', () => ( { store: 'core' } ) );
vi.mock( '@wordpress/data', () => ( {} ) );
vi.mock( '@wordpress/server-side-render', () => ( {
	default: () => null,
	ServerSideRender: () => null,
} ) );

// Every block's metadata and registration script, keyed by its folder.
const metadata = import.meta.glob< { default: Record< string, any > } >(
	'./*/*/block.json',
	{ eager: true }
);
const scripts = import.meta.glob( './*/*/index.{ts,tsx}' );
const editors = import.meta.glob< { default: unknown } >( './*/*/edit.tsx', {
	eager: true,
} );

const folders = Object.keys( metadata )
	.map( ( path ) => path.replace( '/block.json', '' ) )
	.sort();

type Settings = Record< string, any >;

// The inserter category for each source folder, registered in inc/blocks.php.
const CATEGORIES: Record< string, string > = {
	content: 'jmc-content',
	layouts: 'jmc-section',
	site: 'jmc-site',
};

const SAVES_INNER_BLOCKS = [
	'jmc/buttons',
	'jmc/column',
	'jmc/credential-list',
	'jmc/list',
	'jmc/cta-banner',
	'jmc/hero',
	'jmc/prose',
	'jmc/service-grid',
	'jmc/text-with-image',
	'jmc/trust-credentials',
	'jmc/footer',
	'jmc/navigation',
];

// Settings each script registered, by block name. Kept here because the
// config restores mocks, clearing their calls, before each test.
const registered = new Map< string, Settings >();

const settingsFor = ( name: string ): Settings =>
	registered.get( name ) as Settings;

describe( 'block registration', () => {
	beforeAll( async () => {
		vi.mocked( registerBlockType ).mockImplementation( ( (
			name: string,
			settings: Settings
		) => {
			registered.set( name, settings );
		} ) as unknown as typeof registerBlockType );

		for ( const load of Object.values( scripts ) ) {
			await load();
		}
	} );

	it( 'has a registration script for every block', () => {
		expect(
			Object.keys( scripts )
				.map( ( path ) => path.replace( /\/index\.tsx?$/, '' ) )
				.sort()
		).toEqual( folders );
	} );

	it.each( Object.values( CATEGORIES ) )(
		'registers the %s category',
		( slug ) => {
			expect( blocksPhp ).toMatch(
				new RegExp( `'slug'\\s*=>\\s*'${ slug }'` )
			);
		}
	);

	describe.each( folders )( '%s', ( folder ) => {
		const block = metadata[ `${ folder }/block.json` ].default;

		it( 'uses its folder’s category', () => {
			const group = folder.split( '/' )[ 1 ];

			expect( block.category ).toBe( CATEGORIES[ group ] );
		} );

		// The inserter previews a block from its example.
		if ( false !== block.supports?.inserter ) {
			it( 'has an inserter example', () => {
				expect( block.example ).toEqual( expect.any( Object ) );
			} );
		}

		it.each(
			Object.entries( block.attributes ?? {} ) as [ string, Settings ][]
		)( 'declares a type and a valid default for %s', ( _, attribute ) => {
			expect( attribute.type ).toEqual( expect.any( String ) );
			expect( attribute ).toHaveProperty( 'default' );

			if ( attribute.enum ) {
				expect( attribute.enum ).toContain( attribute.default );
			}
		} );

		it( 'registers its block.json metadata', () => {
			// Variations are checked below: some gain an icon component.
			const { variations, ...rest } = block;
			const settings = settingsFor( block.name );

			expect( settings ).toMatchObject( rest );
			expect( settings.variations?.length ).toBe( variations?.length );
		} );

		it( 'edits with its own editor', () => {
			expect( settingsFor( block.name ).edit ).toBe(
				editors[ `${ folder }/edit.tsx` ].default
			);
		} );

		// Rendered on the server: only inner blocks are saved in the post.
		it(
			SAVES_INNER_BLOCKS.includes( block.name )
				? 'saves its inner blocks'
				: 'saves nothing',
			() => {
				const saved = settingsFor( block.name ).save();

				if ( SAVES_INNER_BLOCKS.includes( block.name ) ) {
					expect( saved?.type ).toBe( InnerBlocks.Content );
				} else {
					expect( saved ).toBeNull();
				}
			}
		);
	} );

	it.each( [ 'jmc/button', 'jmc/header-cta' ] )(
		'gives the %s WhatsApp variation the WhatsApp logo',
		( name ) => {
			const { variations } = settingsFor( name );
			const json = Object.values( metadata ).find(
				( { default: block } ) => block.name === name
			)?.default.variations;

			expect( variations ).toHaveLength( json.length );
			variations.forEach( ( variation: Settings, index: number ) =>
				expect( variation ).toEqual(
					'whatsapp' === variation.name
						? { ...json[ index ], icon: WhatsAppIcon }
						: json[ index ]
				)
			);
			expect(
				variations.some(
					( variation: Settings ) => variation.icon === WhatsAppIcon
				)
			).toBe( true );
		}
	);

	describe.each( [ 'jmc/list-item', 'jmc/paragraph' ] )( '%s', ( name ) => {
		it( 'supports splitting on Enter at its text field', () => {
			expect( settingsFor( name ).supports.splitting ).toBe( true );
			expect( settingsFor( name ).attributes.text.role ).toBe(
				'content'
			);
		} );

		it.each( [
			[ { text: 'Fuse ' }, { text: 'boards' }, 'Fuse boards' ],
			[ {}, { text: 'boards' }, 'boards' ],
			[ { text: 'Fuse' }, {}, 'Fuse' ],
		] )(
			'merge %j and %j into “%s”',
			( attributes, attributesToMerge, text ) => {
				expect(
					settingsFor( name ).merge( attributes, attributesToMerge )
				).toEqual( { text } );
			}
		);
	} );
} );
