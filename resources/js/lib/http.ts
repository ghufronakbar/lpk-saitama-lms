/**
 * Small JSON POST for endpoints that are not Inertia visits (saving one
 * exam answer, counting an audio play). Laravel checks the X-XSRF-TOKEN
 * header against the XSRF-TOKEN cookie it sets on every response.
 */
export type JsonResult<T> = { ok: boolean; status: number; data: T };

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

/** Throws only when the network is down; HTTP errors come back with ok = false. */
export async function postJson<T = Record<string, unknown>>(
    url: string,
    body: Record<string, unknown> = {},
): Promise<JsonResult<T>> {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: JSON.stringify(body),
    });

    const data = (await response.json().catch(() => ({}))) as T;

    return { ok: response.ok, status: response.status, data };
}
