/**
 * JSON helpers for admin widgets that talk to the server outside Inertia
 * visits (media picker, tag autocomplete). Same CSRF handling as the
 * Developer Console client.
 */
export {
    consoleGet as getJson,
    consolePost as postJson,
    errorMessage,
    formatBytes,
} from './developerApi';
