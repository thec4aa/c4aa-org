// Hold the HubSpot chat widget back until the page has loaded and the visitor
// does something, or five seconds have passed, whichever comes first (#426).
// The widget is an iframe that pulls in about 1.25 MB of script and ten font
// files; nobody needs it while the page is still loading. functions.php sets
// hsConversationsSettings.loadImmediately = false before HubSpot's loader
// runs, which makes HubSpot wait for widget.load().
(function () {
	var settings = window.hsConversationsSettings;
	if (!settings || settings.loadImmediately !== false) return;

	var EVENTS = ['scroll', 'pointermove', 'pointerdown', 'keydown', 'touchstart'];
	var timer;

	function load() {
		clearTimeout(timer);
		EVENTS.forEach(function (name) {
			window.removeEventListener(name, load);
		});

		function go() {
			window.HubSpotConversations.widget.load();
		}
		// HubSpot's script may not have arrived yet; it runs this queue when it does.
		if (window.HubSpotConversations) {
			go();
		} else {
			(window.hsConversationsOnReady = window.hsConversationsOnReady || []).push(go);
		}
	}

	// Not before the load event: a mouse still moving from the last click, or
	// the browser restoring a scroll position, would count as interaction and
	// bring the widget straight back into the page load.
	function arm() {
		timer = setTimeout(load, 5000);
		EVENTS.forEach(function (name) {
			window.addEventListener(name, load, { passive: true });
		});
	}

	if (document.readyState === 'complete') {
		arm();
	} else {
		window.addEventListener('load', arm);
	}
})();
