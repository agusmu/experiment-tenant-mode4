import { visit } from '../../site.mjs';
import { TENANCY } from '../../tenancy.mjs';

export const dynamic = 'force-dynamic';

/** The same as the home page, as JSON: what checks read. */
export async function GET(request) {
  return Response.json(await visit({ host: request.headers.get('host'), tenancy: TENANCY, stack: 'nextjs' }));
}
