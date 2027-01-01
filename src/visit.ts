import { createServerFn } from '@tanstack/react-start'
import { getRequestHeader } from '@tanstack/react-start/server'
// @ts-expect-error plain JavaScript module
import { visit } from './site.mjs'
// @ts-expect-error plain JavaScript module
import { TENANCY } from './tenancy.mjs'

export type Visit = Record<string, string | number | null>

export const currentVisit = (host: string | undefined): Promise<Visit> =>
  visit({ host, tenancy: TENANCY, stack: 'tanstack' })

export const getVisit = createServerFn({ method: 'GET' }).handler(() =>
  currentVisit(getRequestHeader('host')),
)
