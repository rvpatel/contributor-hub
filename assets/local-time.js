/**
 * Shows meeting times in the viewer's time zone.
 *
 * The server prints each time in UTC. This keeps the UTC text as a tooltip
 * and replaces the visible text with the local time.
 *
 * @package ContributorHub
 */
( function () {
	'use strict';

	var formatter;

	try {
		formatter = new Intl.DateTimeFormat( document.documentElement.lang || undefined, {
			weekday: 'short',
			month: 'short',
			day: 'numeric',
			hour: 'numeric',
			minute: '2-digit',
			timeZoneName: 'short'
		} );
	} catch ( error ) {
		return;
	}

	document.querySelectorAll( 'time[data-contributor-hub-time]' ).forEach( function ( element ) {
		var date = new Date( element.getAttribute( 'datetime' ) );

		if ( isNaN( date.getTime() ) ) {
			return;
		}

		element.title = element.textContent;
		element.textContent = formatter.format( date );
	} );
}() );
