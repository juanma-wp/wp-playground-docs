(function () {
	var button = document.getElementById('docs-open-github-export');
	if (!button) {
		return;
	}
	button.addEventListener('click', function () {
		try {
			var topWindow = window.top;
			var url = new URL(topWindow.location.href);
			url.searchParams.set('modal', 'github-export');
			topWindow.location.assign(url.toString());
		} catch (error) {
			window.alert(
				'Open the Playground Dock, click Export, then Export to GitHub. Connect GitHub if asked, confirm the form targets juanma-wp/wp-playground-docs and docs/, then click Create pull request.'
			);
		}
	});
})();
