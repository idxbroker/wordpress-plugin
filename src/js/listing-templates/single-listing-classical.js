jQuery(document).ready(function() {
	// Ignore smooth-scroll options embedded in link markup (data-ss-opts).
	jQuery( ".navigation a" ).removeAttr( "data-ss-opts" ).smoothScroll();
	jQuery( ".iframe-wrap" ).fitVids();
});

jQuery(function( $ ){
	$('body').scrollspy({ target: '#listing-sidebar' })

	$(window).scroll(function () {
	  if ($(document).scrollTop() > 1 ) {
		$('#listing-sidebar').addClass('expand');
	  } else {
		$('#listing-sidebar').removeClass('expand');
	  }
	});

});
