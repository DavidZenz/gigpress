jQuery(document).ready(function($) {
	$("a.gigpress-links-toggle").click(function() {
		const target = $(this).attr("href").replace(document.location.href,'');
		$(target).fadeToggle("fast");
		$(this).toggleClass("gigpress-link-active");
		$(this).attr('aria-expanded', $(this).hasClass('gigpress-link-active') ? 'true' : 'false');
		return false;
	});
	$("select.gigpress_menu").change(function()
	{
		// Native date forms use their explicit submit button, including without JavaScript.
		if ($(this).closest('form.gigpress-date-filter').length) return;
		try {
			const destination = new URL($(this).val(), document.baseURI);
			if (destination.protocol === 'http:' || destination.protocol === 'https:') window.location = destination.href;
		} catch (error) { /* Leave an invalid legacy destination unchanged. */ }
	});
});
