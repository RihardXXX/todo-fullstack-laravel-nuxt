import { FetchError } from 'ofetch'
import type { ApiError } from '~/types'

/**
 * Pull a human-readable message out of an unknown thrown value,
 * preferring the API's unified `{ message }` envelope.
 */
export function extractError(e: unknown): string {
  if (e instanceof FetchError) {
    const data = e.data as ApiError | undefined
    return data?.message ?? e.message
  }
  if (e instanceof Error) {
    return e.message
  }
  return 'Что-то пошло не так'
}

/**
 * Pull Laravel-style field validation errors ({ field: string[] }) from a
 * failed request, or an empty object when there are none.
 */
export function extractValidationErrors(e: unknown): Record<string, string[]> {
  if (e instanceof FetchError) {
    const data = e.data as ApiError | undefined
    return data?.errors ?? {}
  }
  return {}
}
