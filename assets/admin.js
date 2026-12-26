( function () {
	var form = document.getElementById( 'twaw-form' );
	if ( ! form ) {
		return;
	}
	form.addEventListener( 'submit', function () {
		var button = document.getElementById( 'twaw-submit' );
		var spinner = document.getElementById( 'twaw-spinner' );
		var wait = document.getElementById( 'twaw-wait' );
		// The button stays disabled while its own request runs.
		button.disabled = true;
		spinner.classList.add( 'is-active' );
		wait.hidden = false;
	} );
} )();
