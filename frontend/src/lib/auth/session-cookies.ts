// Names of this app's own session-related cookies. No Node imports: middleware (Edge runtime) reads them too.

/** httpOnly device fingerprint cookie (set at login; identifies the device, not the session). */
export const DEVICE_FP_COOKIE = 'aipt-device-fp';

/**
 * httpOnly 60-second cache of "this user's device is active" (middleware). Its value is the user id, so it never
 * carries over to another account signed in later in the same browser; cleared on every sign-out.
 */
export const DEVICE_CHECK_COOKIE = 'aipt-ds-valid';
