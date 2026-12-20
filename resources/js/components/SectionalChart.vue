<script setup lang="ts">
import { computed } from 'vue'

/**
 * Decorative sectional-chart texture (DESIGN.md: Sectional-chart texture).
 * Contours, a lat/long grid with ticks, faint maximum-elevation figures,
 * a water area and, optionally, a route. It is aria-hidden: whatever the
 * route shows must also be given in text next to it.
 *
 * Colours come from the chart tokens through `currentColor`, so the chart
 * follows the theme (no CSS variables in SVG presentation attributes).
 */
export interface ChartStop {
  code: string
  /** Position in the 800 × 360 viewBox. */
  x: number
  y: number
  /** Label placement relative to the marker. */
  label?: 'above' | 'below' | 'left' | 'right'
}

const props = withDefaults(
  defineProps<{
    stops?: ChartStop[]
    /** Index of the leg drawn solid in the accent (stops[i] → stops[i + 1]). */
    currentLeg?: number | null
  }>(),
  { stops: () => [], currentLeg: null }
)

const legs = computed(() =>
  props.stops.slice(0, -1).map((from, index) => ({
    from,
    to: props.stops[index + 1],
    current: index === props.currentLeg,
  }))
)

const currentLegEnds = computed(() => {
  const leg = legs.value.find((l) => l.current)
  return leg ? [leg.from, leg.to] : []
})

function labelPosition(stop: ChartStop) {
  switch (stop.label ?? 'above') {
    case 'below':
      return { x: stop.x, y: stop.y + 26, anchor: 'middle' }
    case 'left':
      return { x: stop.x - 14, y: stop.y + 4, anchor: 'end' }
    case 'right':
      return { x: stop.x + 14, y: stop.y + 4, anchor: 'start' }
    default:
      return { x: stop.x, y: stop.y - 16, anchor: 'middle' }
  }
}

// Grid lines every 200 units, with tick marks every 20 along them.
const gridX = [200, 400, 600]
const gridY = [120, 280]
const ticks = Array.from({ length: 40 }, (_, i) => i * 20)
</script>

<template>
  <svg
    viewBox="0 0 800 360"
    preserveAspectRatio="xMaxYMid slice"
    class="h-full w-full"
    aria-hidden="true"
    focusable="false"
  >
    <rect width="800" height="360" class="text-chart-bg" fill="currentColor" />

    <!-- Water -->
    <path
      class="text-chart-water"
      fill="currentColor"
      d="M380 360 C 420 318, 470 300, 540 302 C 610 304, 650 280, 700 290 C 745 299, 775 318, 800 312 L 800 360 Z"
    />

    <!-- Contours -->
    <g
      class="text-chart-line"
      fill="none"
      stroke="currentColor"
      stroke-width="1.2"
    >
      <path
        d="M470 0 C 480 60, 540 90, 600 110 C 660 130, 690 180, 760 190 C 780 193, 790 200, 800 205"
      />
      <path
        d="M500 0 C 510 50, 560 72, 620 92 C 680 112, 710 160, 780 168 L 800 170"
      />
      <path d="M540 0 C 548 36, 590 54, 640 72 C 690 90, 730 130, 800 140" />
      <path d="M600 0 C 608 22, 640 36, 680 50 C 720 64, 760 96, 800 102" />
      <ellipse cx="640" cy="200" rx="70" ry="30" />
      <ellipse cx="640" cy="200" rx="44" ry="18" />
      <ellipse cx="640" cy="200" rx="20" ry="8" />
      <path
        d="M300 360 C 320 300, 360 270, 420 250 C 470 234, 500 200, 560 196"
      />
      <path
        d="M250 360 C 270 290, 330 240, 400 222 C 450 210, 480 176, 540 170"
      />
      <path d="M140 0 C 170 70, 120 140, 170 210 C 210 266, 180 320, 200 360" />
      <path d="M90 0 C 120 80, 60 150, 110 220 C 150 276, 120 330, 140 360" />
    </g>

    <!-- Lat/long grid with ticks -->
    <g class="text-chart-grid" stroke="currentColor" stroke-width="1">
      <line
        v-for="x in gridX"
        :key="`gx${x}`"
        :x1="x"
        y1="0"
        :x2="x"
        y2="360"
      />
      <line
        v-for="y in gridY"
        :key="`gy${y}`"
        x1="0"
        :y1="y"
        x2="800"
        :y2="y"
      />
      <template v-for="y in gridY" :key="`ty${y}`">
        <line
          v-for="t in ticks"
          :key="t"
          :x1="t"
          :y1="y - 4"
          :x2="t"
          :y2="y + 4"
        />
      </template>
      <template v-for="x in gridX" :key="`tx${x}`">
        <line
          v-for="t in ticks.filter((v) => v <= 360)"
          :key="t"
          :x1="x - 4"
          :y1="t"
          :x2="x + 4"
          :y2="t"
        />
      </template>
    </g>

    <!-- Maximum elevation figures -->
    <g
      class="font-sans text-chart-grid"
      fill="currentColor"
      opacity="0.55"
      font-weight="700"
    >
      <text x="520" y="215" font-size="64">
        20
        <tspan font-size="32" dy="-28">3</tspan>
      </text>
      <text x="250" y="90" font-size="40">
        12
        <tspan font-size="20" dy="-18">6</tspan>
      </text>
    </g>

    <!-- Route -->
    <g v-if="stops.length" class="font-mono" font-size="13" font-weight="600">
      <g
        v-for="leg in legs.filter((l) => !l.current)"
        :key="`${leg.from.code}-${leg.to.code}`"
        class="text-chart-ink"
        stroke="currentColor"
        stroke-width="1.5"
        stroke-dasharray="5 5"
      >
        <line :x1="leg.from.x" :y1="leg.from.y" :x2="leg.to.x" :y2="leg.to.y" />
      </g>
      <g
        v-for="leg in legs.filter((l) => l.current)"
        :key="`current-${leg.from.code}`"
        class="text-primary"
        stroke="currentColor"
        stroke-width="4"
        stroke-linecap="round"
      >
        <line :x1="leg.from.x" :y1="leg.from.y" :x2="leg.to.x" :y2="leg.to.y" />
      </g>

      <!-- Markers: the current leg's ends get the accent and crosshair ticks. -->
      <g v-for="stop in stops" :key="stop.code">
        <template v-if="currentLegEnds.includes(stop)">
          <g class="text-primary" stroke="currentColor" stroke-width="2.5">
            <line
              :x1="stop.x - 18"
              :y1="stop.y"
              :x2="stop.x - 12"
              :y2="stop.y"
            />
            <line
              :x1="stop.x + 12"
              :y1="stop.y"
              :x2="stop.x + 18"
              :y2="stop.y"
            />
            <line
              :x1="stop.x"
              :y1="stop.y - 18"
              :x2="stop.x"
              :y2="stop.y - 12"
            />
            <line
              :x1="stop.x"
              :y1="stop.y + 12"
              :x2="stop.x"
              :y2="stop.y + 18"
            />
            <circle
              :cx="stop.x"
              :cy="stop.y"
              r="10"
              class="text-chart-bg"
              fill="currentColor"
            />
            <circle :cx="stop.x" :cy="stop.y" r="10" fill="none" />
          </g>
        </template>
        <g v-else class="text-chart-ink" stroke="currentColor" stroke-width="2">
          <circle
            :cx="stop.x"
            :cy="stop.y"
            r="7"
            class="text-chart-bg"
            fill="currentColor"
          />
          <circle :cx="stop.x" :cy="stop.y" r="7" fill="none" />
        </g>
        <text
          class="text-chart-ink"
          fill="currentColor"
          :x="labelPosition(stop).x"
          :y="labelPosition(stop).y"
          :text-anchor="labelPosition(stop).anchor"
        >
          {{ stop.code }}
        </text>
      </g>
    </g>
  </svg>
</template>
