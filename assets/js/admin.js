/**
 * DevLab Tag Dock: remembers that the one-time notice was
 * dismissed. WordPress itself hides the notice; this only saves the choice.
 *
 * @package DevLab_Tag_Dock
 */

( function () {
	'use strict';

	if ( 'undefined' === typeof devlabHfs ) {
		return;
	}

	/**
	 * Sends the dismissal to the server when the notice's close button is clicked.
	 *
	 * @param {Event} event Click event.
	 */
	function dismissNotice( event ) {
		var button = event.target.closest ? event.target.closest( '.devlab-hfs-notice .notice-dismiss' ) : null;
		var body   = new URLSearchParams();
		var options;

		if ( ! button ) {
			return;
		}

		body.append( 'action', 'devlab_hfs_dismiss_notice' );
		body.append( 'nonce', devlabHfs.nonce );

		options = {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		};

		fetch( devlabHfs.ajaxUrl, options );
	}

	document.addEventListener( 'click', dismissNotice );
}() );
