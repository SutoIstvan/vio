export type StreamedEvent = { event: string; data: unknown };

/**
 * Reads server-sent events of a fetch() response as they arrive.
 * (EventSource can't send a POST request.)
 */
export async function* readEventStream(
    response: Response,
): AsyncGenerator<StreamedEvent> {
    if (response.body === null) {
        return;
    }

    const reader = response.body
        .pipeThrough(new TextDecoderStream())
        .getReader();
    let buffer = '';

    try {
        while (true) {
            const { done, value } = await reader.read();

            if (done) {
                return;
            }

            buffer += value;

            const blocks = buffer.split('\n\n');
            buffer = blocks.pop() ?? '';

            for (const block of blocks) {
                const parsed = parseEvent(block);

                if (parsed !== null) {
                    yield parsed;
                }
            }
        }
    } finally {
        reader.releaseLock();
    }
}

function parseEvent(block: string): StreamedEvent | null {
    let event = 'message';
    let data = '';

    for (const line of block.split('\n')) {
        if (line.startsWith('event: ')) {
            event = line.slice(7);
        } else if (line.startsWith('data: ')) {
            data += line.slice(6);
        }
    }

    return data === '' ? null : { event, data: JSON.parse(data) };
}

/** Laravel's CSRF token for fetch(), from the cookie it sets for this. */
export function xsrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie === undefined
        ? ''
        : decodeURIComponent(cookie.slice('XSRF-TOKEN='.length));
}
