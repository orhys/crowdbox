export type TrackCard = {
    id: number;
    spotify_id: string;
    name: string;
    artists: string;
    album: string | null;
    image_url: string | null;
    duration_ms: number;
    explicit: boolean;
};

export type QueueEntry = {
    id: number;
    track: TrackCard;
    source: 'request' | 'engine';
    status: 'queued' | 'sent' | 'playing';
    score: number;
    requested_by: string | null;
    mine: boolean;
    my_vote: -1 | 0 | 1;
};

export type PlayerState = {
    track: {
        spotify_id: string;
        name: string;
        artist_names: string;
        album: string | null;
        image_url: string | null;
        duration_ms: number;
    };
    progress_ms: number;
    is_playing: boolean;
    device: string | null;
    fetched_at: number;
};

export type SessionState = {
    id: number;
    started_at: string;
    requests_paused: boolean;
    player: PlayerState | null;
    player_error: string | null;
    now_playing: QueueEntry | null;
    up_next: QueueEntry[];
    queue: QueueEntry[];
    present_count: number;
    taste_count: number;
};

export type SearchResult = {
    spotify_id: string;
    uri: string;
    name: string;
    artist_names: string;
    album: string | null;
    image_url: string | null;
    duration_ms: number;
    explicit: boolean;
    allowed: boolean;
};
