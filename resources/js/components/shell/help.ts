/** A help topic as `ShowHelpController` returns it (`App\Services\General\HelpLibrary`). */
export interface HelpTopicSummary {
  slug: string
  title: string
}

export interface HelpTopic extends HelpTopicSummary {
  /** Rendered from the topic's markdown on the server; raw HTML is stripped. */
  html: string
  related: HelpTopicSummary[]
  topics: HelpTopicSummary[]
}

/** Links between topics are written `help:slug` in the markdown. */
export function helpSlug(href: string | null): string | null {
  return href?.startsWith('help:') ? href.slice(5) || null : null
}
