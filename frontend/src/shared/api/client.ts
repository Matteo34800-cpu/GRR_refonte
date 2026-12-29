/** Erreur renvoyée par l'API. Le message est une clé de traduction, avec ses paramètres, ou un texte. */
export class ApiError extends Error {
  constructor(
    readonly status: number,
    message: string,
    readonly params: Record<string, string | number> = {},
    /** Données propres à certains refus, comme la liste des réservations en conflit. */
    readonly details?: unknown,
  ) {
    super(message);
  }

  /** Refusé à cette personne, ou à quelqu'un qui n'est pas connecté. */
  get isForbidden(): boolean {
    return this.status === 401 || this.status === 403;
  }
}

async function request<T>(method: string, path: string, body?: unknown): Promise<T> {
  // Pour un envoi de fichier, le navigateur écrit lui-même l'en-tête
  const isJson = body !== undefined && !(body instanceof FormData);
  const response = await fetch(`/api${path}`, {
    method,
    headers: { Accept: 'application/json', ...(isJson ? { 'Content-Type': 'application/json' } : {}) },
    body: isJson ? JSON.stringify(body) : (body as FormData | undefined),
  });
  if (response.status === 204) {
    return undefined as T;
  }
  const payload: unknown = await response.json().catch(() => null);
  if (!response.ok) {
    const { error, params, details } = (payload ?? {}) as { error?: string; params?: Record<string, string | number>; details?: unknown };
    throw new ApiError(response.status, error ?? `Erreur ${response.status}`, params, details);
  }
  return payload as T;
}

export const api = {
  get: <T>(path: string) => request<T>('GET', path),
  delete: <T>(path: string) => request<T>('DELETE', path),
  post: <T>(path: string, body: unknown = {}) => request<T>('POST', path, body),
  put: <T>(path: string, body: unknown) => request<T>('PUT', path, body),
};
