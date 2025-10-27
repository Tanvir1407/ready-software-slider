document.addEventListener('DOMContentLoaded', function () {
  var sliders = document.querySelectorAll('.rss-slider');

  if (sliders.length > 0) {
    sliders.forEach(function (slider) {
      
  // Defaults: xl 4, lg/md 3, sm 2, mobile 1
  var perPage = parseInt(slider.dataset.perPage) || 4;
  var gap = slider.dataset.gap || '1.5rem';
      var isAutoWidth = slider.dataset.autoWidth === 'true';

      // New: device-wise per-page overrides
  var perPageDesktop = parseInt(slider.dataset.perPageDesktop);
  var perPageTablet  = parseInt(slider.dataset.perPageTablet);
  var perPageMobile  = parseInt(slider.dataset.perPageMobile);

      var options = {
        type: 'loop',
        perMove: 1,
        autoplay: false,
        arrows: true,
        pagination: false,
        gap: gap,
        autoWidth: isAutoWidth,
        perPage: isAutoWidth ? undefined : (Number.isFinite(perPageDesktop) ? perPageDesktop : perPage),
        breakpoints: {
          // lg/md
          1024: {
            perPage: isAutoWidth ? undefined : (Number.isFinite(perPageTablet) ? perPageTablet : 3),
          },
          // sm
          768: {
            perPage: isAutoWidth ? undefined : (Number.isFinite(perPageMobile) ? perPageMobile : 2),
          },
          // mobile
          480: {
            perPage: isAutoWidth ? undefined : 1,
          },
        },
      };

      new Splide(slider, options).mount();
    });
  }
});