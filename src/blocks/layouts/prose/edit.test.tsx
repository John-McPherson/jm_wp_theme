import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import Edit from './edit';
import metadata from './block.json';
import { TEMPLATE } from './template';

import heading from '../../content/heading/block.json';
import list from '../../content/list/block.json';
import paragraph from '../../content/paragraph/block.json';

vi.mock(
	'@wordpress/block-editor',
	() => import( '../../../../tests/unit/mocks/block-editor' )
);

const renderEdit = ( attributes: { palette?: string } = {} ) => {
	const setAttributes = vi.fn();

	render(
		<Edit
			attributes={ { palette: 'default', ...attributes } }
			setAttributes={ setAttributes }
		/>
	);

	return setAttributes;
};

const section = () => document.querySelector( 'section' ) as HTMLElement;

const paletteControl = () =>
	screen.getByRole( 'combobox', { name: 'PALETTE' } ) as HTMLSelectElement;

describe( 'Prose edit', () => {
	afterEach( cleanup );

	it( 'holds headings, paragraphs and lists, seeded from its template', () => {
		renderEdit();

		const inner = screen.getByTestId( 'inner-blocks' );

		expect( inner.parentElement?.className ).toBe(
			'jmc-section__column jmc-prose__content'
		);
		expect( inner.parentElement?.parentElement?.className ).toBe(
			'jmc-section__container'
		);
		expect( JSON.parse( inner.dataset.settings ?? '{}' ) ).toEqual( {
			allowedBlocks: [ 'jmc/heading', 'jmc/paragraph', 'jmc/list' ],
			template: TEMPLATE,
			// Unlocked, so blocks can be added, moved and removed.
			templateLock: false,
		} );
	} );

	it.each( [ heading, paragraph, list ] )(
		'lets $name be inserted inside it',
		( { ancestor } ) => {
			expect( ancestor ).toContain( 'jmc/prose' );
		}
	);

	it( 'starts with an H2, below the page title', () => {
		expect( TEMPLATE ).toEqual( [
			[ 'jmc/heading', { level: '2' } ],
			[ 'jmc/paragraph' ],
		] );
	} );

	it.each( [
		[ 'default', 'jmc-section jmc-prose' ],
		[ 'secondary', 'jmc-section jmc-prose jmc-palette--secondary' ],
		[ 'inverse', 'jmc-section jmc-prose jmc-palette--inverse' ],
		[ 'unknown', 'jmc-section jmc-prose' ],
	] )( 'styles the %s palette', ( palette, classes ) => {
		renderEdit( { palette } );

		expect( section().className ).toBe( classes );
	} );

	it( 'offers exactly the palettes block.json allows', () => {
		renderEdit();

		expect(
			Array.from( paletteControl().options, ( option ) => option.value )
		).toEqual( expect.arrayContaining( metadata.attributes.palette.enum ) );
		expect( paletteControl().options ).toHaveLength(
			metadata.attributes.palette.enum.length
		);
	} );

	it( 'changes the palette', () => {
		const setAttributes = renderEdit();

		expect( paletteControl().value ).toBe( 'default' );

		fireEvent.change( paletteControl(), {
			target: { value: 'inverse' },
		} );

		expect( setAttributes ).toHaveBeenCalledWith( { palette: 'inverse' } );
	} );
} );
