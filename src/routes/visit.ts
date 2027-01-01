import { createFileRoute } from '@tanstack/react-router'
import { currentVisit } from '../visit'

/** The same as the home page, as JSON: what checks read. */
export const Route = createFileRoute('/visit')({
  server: {
    handlers: {
      GET: async ({ request }) => Response.json(await currentVisit(request.headers.get('host') ?? undefined)),
    },
  },
})
