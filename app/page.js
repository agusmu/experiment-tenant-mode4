import { headers } from 'next/headers';
import { visit } from '../site.mjs';
import { TENANCY } from '../tenancy.mjs';

export const dynamic = 'force-dynamic';

export default async function Page() {
  const h = await headers();
  const v = await visit({ host: h.get('host'), tenancy: TENANCY, stack: 'nextjs' });

  return (
    <main>
      <h1>fixture:nextjs ok</h1>
      <p>{v.site}{v.database ? ` · ${v.engine} ${v.database} · ${v.visits} visits` : ''}</p>
      <pre id="visit">{JSON.stringify(v, null, 2)}</pre>
    </main>
  );
}
