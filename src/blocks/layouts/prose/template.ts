/**
 * The section's starting inner blocks.
 *
 * Kept apart from `edit.tsx` so tests can check it against each block's
 * `parent` and `ancestor` rules without loading the editor.
 */

// The page title is the H1, so long-form text starts at H2.
export const TEMPLATE = [
	[ 'jmc/heading', { level: '2' } ],
	[ 'jmc/paragraph' ],
];
