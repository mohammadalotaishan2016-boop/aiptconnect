// Shared by the login and registration pages and routes (browser-safe: no Node imports).

/** Laravel portal usernames are `alpha_dash` (portal_clients.username, max 255). */
export const PORTAL_USERNAME = /^[A-Za-z0-9_-]{1,255}$/;

export const PORTAL_USERNAME_HINT = 'Use letters, numbers, dashes or underscores only (no spaces).';

/** Staff (administrator / sub_administrator) login usernames in profiles.username: lowercase, 3–64 (DB constraint). */
export const STAFF_USERNAME = /^[a-z0-9_-]{3,64}$/;

export const STAFF_USERNAME_HINT = 'Use 3–64 letters, numbers, dashes or underscores (no spaces).';
