import type {
  LayerSpecification,
  StyleSpecification,
  TransformStyleFunction,
} from 'maplibre-gl'

/**
 * Base map: OpenFreeMap's "positron" style (OpenStreetMap data, no API key),
 * recoloured with our chart tokens so maps match the sectional-chart look in
 * light and dark. Roads, rail and boundaries stay faint; buildings and
 * suburbs are hidden.
 */
export const BASE_STYLE_URL = 'https://tiles.openfreemap.org/styles/positron'

/** Font for our own map labels; must exist on the style's glyph server. */
export const MAP_FONT = ['Noto Sans Regular']
export const MAP_FONT_BOLD = ['Noto Sans Bold']

/**
 * Read a colour token (e.g. `--chart-bg`) as the theme currently sets it.
 * Only base tokens: maplibre can't parse the derived `color-mix()` ones
 * (`--accent-soft`, `--accent-text`, the dark `-soft` tints).
 */
export function token(name: string): string {
  return getComputedStyle(document.documentElement)
    .getPropertyValue(name)
    .trim()
}

interface ChartColours {
  land: string
  water: string
  line: string
  grid: string
  ink: string
  surface: string
}

function chartColours(): ChartColours {
  return {
    land: token('--chart-bg'),
    water: token('--chart-water'),
    line: token('--chart-line'),
    grid: token('--chart-grid'),
    ink: token('--chart-ink'),
    surface: token('--surface'),
  }
}

const hidden = (layer: LayerSpecification): LayerSpecification => ({
  ...layer,
  layout: { ...layer.layout, visibility: 'none' },
})

function recolour(
  layer: LayerSpecification,
  c: ChartColours
): LayerSpecification {
  const id = layer.id
  switch (layer.type) {
    case 'background':
      return { ...layer, paint: { 'background-color': c.land } }
    case 'fill':
      if (/building|residential|pier/.test(id)) return hidden(layer)
      if (id.includes('water')) {
        return { ...layer, paint: { ...layer.paint, 'fill-color': c.water } }
      }
      if (/ice|glacier/.test(id)) {
        return { ...layer, paint: { ...layer.paint, 'fill-color': c.surface } }
      }
      return {
        ...layer,
        paint: { ...layer.paint, 'fill-color': c.line, 'fill-opacity': 0.35 },
      }
    case 'line':
      if (id.includes('waterway')) {
        return { ...layer, paint: { ...layer.paint, 'line-color': c.water } }
      }
      if (id.includes('boundary')) {
        return {
          ...layer,
          paint: { ...layer.paint, 'line-color': c.grid, 'line-opacity': 0.8 },
        }
      }
      return {
        ...layer,
        paint: { ...layer.paint, 'line-color': c.line, 'line-opacity': 0.7 },
      }
    case 'symbol':
      // Roads and state/province names are clutter at flying scale.
      if (/shield|oneway|highway|road|state/.test(id)) return hidden(layer)
      return {
        ...layer,
        paint: {
          ...layer.paint,
          'text-color': c.ink,
          'text-halo-color': c.land,
          'text-halo-width': 1.2,
        },
      }
    default:
      return layer
  }
}

/** For `map.setStyle(BASE_STYLE_URL, { transformStyle: themedStyle })`. */
export const themedStyle: TransformStyleFunction = (
  _previous,
  next
): StyleSpecification => {
  const colours = chartColours()
  return { ...next, layers: next.layers.map((l) => recolour(l, colours)) }
}
