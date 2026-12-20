import type { Metar } from '@/components/airport/airport'
import { metar as metarRoute } from '@/routes/airport'
import { useHttp } from '@inertiajs/vue3'
import { type Ref, computed, watch } from 'vue'

/**
 * The weather at an airport, looked up again whenever the ICAO changes.
 * `undefined` while loading, `null` when there's no report.
 */
export function useMetar(
  icao: () => string | null
): Ref<Metar | null | undefined> {
  const request = useHttp<Record<string, never>, { metar: Metar | null }>(
    'get',
    () => metarRoute.url(icao() ?? ''),
    {}
  )
  watch(
    icao,
    (code) => {
      request.cancel()
      if (!code) return
      request.submit().catch(() => {
        // No report is shown as no weather; nothing else to do.
      })
    },
    { immediate: true }
  )
  return computed(() => {
    if (!icao()) return null
    return request.processing ? undefined : (request.response?.metar ?? null)
  })
}
