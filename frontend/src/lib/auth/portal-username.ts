// Shared by the login and registration pages and routes (browser-safe: no Node imports).

/** Laravel portal usernames are `alpha_dash` (portal_clients.username, max 255). */
export const PORTAL_USERNAME = /^[A-Za-z0-9_-]{1,255}$/;

export const PORTAL_USERNAME_HINT = 'Use letters, numbers, dashes or underscores only (no spaces).';
