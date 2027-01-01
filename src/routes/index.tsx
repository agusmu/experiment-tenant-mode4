import { createFileRoute } from '@tanstack/react-router'
import { getVisit } from '../visit'

export const Route = createFileRoute('/')({
  loader: () => getVisit(),
  component: Home,
})

function Home() {
  const v = Route.useLoaderData()
  return (
    <main>
      <h1>fixture:tanstack ok</h1>
      <p>
        {v.site}
        {v.database ? ` · ${v.engine} ${v.database} · ${v.visits} visits` : ''}
      </p>
      <pre id="visit">{JSON.stringify(v, null, 2)}</pre>
    </main>
  )
}
