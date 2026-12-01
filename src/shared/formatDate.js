/**
 * Site-formatted date/time for an ISO 8601 UTC timestamp from the API.
 */
import { dateI18n, getSettings } from '@wordpress/date';

/**
 * @param {string|null} iso ISO 8601 timestamp.
 * @return {string} Formatted date, or an empty string.
 */
export default function formatDate( iso ) {
	return iso ? dateI18n( getSettings().formats.datetime, iso ) : '';
}
