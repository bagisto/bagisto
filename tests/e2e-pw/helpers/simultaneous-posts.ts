export interface SimultaneousPosts {
    path: string;
    payload?: Record<string, unknown>;
    times: number;
}

export interface SimultaneousPostResponse {
    status: number;
    body: any;
}

export async function postSimultaneously(
    request: SimultaneousPosts,
): Promise<SimultaneousPostResponse[]> {
    const baseUrl =
        document
            .querySelector('meta[name="base-url"]')
            ?.getAttribute("content") ?? window.location.origin;

    const url = `${baseUrl.replace(/(?<!\/)\/+$/, "")}/${request.path.replace(/^\/+/, "")}`;

    const send = () =>
        (window as any).axios.post(url, request.payload ?? {}, {
            validateStatus: () => true,
        });

    const responses = await Promise.all(
        Array.from({ length: request.times }, send),
    );

    return responses.map((response: any) => ({
        status: response.status,
        body: response.data,
    }));
}
