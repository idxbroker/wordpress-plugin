jQuery(document).ready(function() {
	// Ignore smooth-scroll options embedded in link markup (data-ss-opts).
	jQuery( ".navigation a" ).removeAttr( "data-ss-opts" ).smoothScroll();
	jQuery( ".iframe-wrap" ).fitVids();
});

jQuery(function( $ ){

	$(window).scroll(function () {
	  if ($(document).scrollTop() > 100 ) {
		$('.scroll').addClass('scroll-hide');
	  } else {
		$('.scroll').removeClass('scroll-hide');
	  }
	});
	
});
