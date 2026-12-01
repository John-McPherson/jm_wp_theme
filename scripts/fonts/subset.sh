#!/usr/bin/env bash
#
# Subset the theme's WOFF2 fonts to the Latin and Latin Extended ranges.
#
# The upstream files carry Cyrillic, Greek and Vietnamese glyphs the site never
# shows. Subsetting keeps every character an English-language site needs (£, €,
# accented names, typographic quotes and dashes) at a fraction of the size.
#
# UNICODES must match the `unicodeRange` on every `fontFace` in theme.json, so
# the browser never asks a subset for a glyph it doesn't have. Change both
# together.
#
# Subsetting is idempotent, so the script rewrites src/assets/fonts in place.
# To add glyphs back, restore the full upstream file first (it's in the git
# history), then run the script again.
#
# Needs fontTools with Brotli for WOFF2 (`pip install fonttools brotli`).
# Run `npm run fonts:subset`, then `npm run build` to copy the result to build/.

set -euo pipefail

root="$( cd "$( dirname "${BASH_SOURCE[0]}" )/../.." && pwd )"
fonts_dir="$root/src/assets/fonts"

# Google Fonts' `latin` and `latin-ext` ranges, merged.
UNICODES='U+0000-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2000-206F,U+20A0-20C0,U+2113,U+2122,U+2191,U+2193,U+2212,U+2215,U+2C60-2C7F,U+A720-A7FF,U+FEFF,U+FFFD'

# Added to pyftsubset's default features (kern, liga, calt, ccmp, locl, mark,
# mkmk, frac and friends): the numeral styles, so tabular and lining figures
# stay available to CSS `font-variant-numeric`.
FEATURES='lnum,onum,pnum,tnum'

if ! command -v pyftsubset > /dev/null; then
	echo 'pyftsubset not found. Install fontTools: pip install fonttools brotli' >&2
	exit 1
fi

shopt -s nullglob
fonts=( "$fonts_dir"/*.woff2 )

if [ ${#fonts[@]} -eq 0 ]; then
	echo "No WOFF2 files in $fonts_dir" >&2
	exit 1
fi

for font in "${fonts[@]}"; do
	tmp="$font.subset"
	before=$( wc -c < "$font" | tr -d ' ' )

	pyftsubset "$font" \
		--unicodes="$UNICODES" \
		--layout-features+="$FEATURES" \
		--flavor=woff2 \
		--output-file="$tmp"

	mv "$tmp" "$font"

	after=$( wc -c < "$font" | tr -d ' ' )
	printf '%-32s %7s -> %7s bytes\n' "$( basename "$font" )" "$before" "$after"
done
