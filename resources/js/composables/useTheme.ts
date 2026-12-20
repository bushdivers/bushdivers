import { useColorMode } from '@vueuse/core'
import { computed } from 'vue'

/**
 * Theme preference. Stored in localStorage under `bd-theme`; with no stored
 * value it follows prefers-color-scheme. The inline script in app.blade.php
 * applies the same rules before first paint, so keep the two in step.
 */
export const THEME_STORAGE_KEY = 'bd-theme'

export function useTheme() {
  const mode = useColorMode({
    storageKey: THEME_STORAGE_KEY,
    modes: { light: 'th-light', dark: 'th-dark' },
    disableTransition: true,
  })

  const isDark = computed(() => mode.state.value === 'dark')

  function toggle() {
    mode.value = isDark.value ? 'light' : 'dark'
  }

  return { isDark, toggle }
}
