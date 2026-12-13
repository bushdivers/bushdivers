import { router } from '@inertiajs/vue3'

/** Report a front-end error to the server (POST /error). */
export function postError(error: unknown, info?: string) {
  const err = error instanceof Error ? error : new Error(String(error))
  router.post(
    '/error',
    {
      message: err.message,
      stack: err.stack || info || '',
      url: window.location.pathname,
    },
    { preserveState: true, preserveScroll: true }
  )
}
