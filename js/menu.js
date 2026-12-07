// Hamburger (and the mobile logo / header colour swap that goes with it)
document.addEventListener('DOMContentLoaded', function() {
  var menuToggle = document.querySelector('.menu-toggle');
  var mainNavigation = document.querySelector('.main-navigation');
  if (!menuToggle || !mainNavigation) {
    return;
  }

  var logoC4aaMobileRed = document.querySelector('.logo-c4aa-mobile--red');
  var logoC4aaMobileWhite = document.querySelector('.logo-c4aa-mobile--white');
  var siteHeader = document.querySelector('.site-header');
  var widthIsMobile = checkWidth();

  function isOpen() {
    return menuToggle.getAttribute('aria-expanded') === 'true';
  }

  function setMenu(open) {
    menuToggle.classList.toggle('active', open);
    menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    mainNavigation.style.display = (open || !widthIsMobile) ? 'block' : 'none';
    if (logoC4aaMobileRed) logoC4aaMobileRed.classList.toggle('active', !open);
    if (logoC4aaMobileWhite) logoC4aaMobileWhite.classList.toggle('active', open);
    if (siteHeader) siteHeader.classList.toggle('active', open);
  }

  menuToggle.addEventListener('click', function() {
    setMenu(!isOpen());
  });

  // Escape closes the menu and puts focus back on the toggle
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && isOpen()) {
      setMenu(false);
      menuToggle.focus();
    }
  });

  // Only react when the viewport crosses the mobile breakpoint. Mobile
  // browsers fire resize when the URL bar collapses or the keyboard opens,
  // and that shouldn't snap an open menu shut.
  window.addEventListener('resize', function() {
    var nowMobile = checkWidth();
    if (nowMobile === widthIsMobile) {
      return;
    }
    widthIsMobile = nowMobile;
    setMenu(false);
  });
});

// Check if the screen is mobile

function checkWidth() {
  return window.innerWidth < 769;
}

// A footer item that only opens a dropdown ("More") links to "#". Without
// this, clicking or tapping it jumps to the top of the page.
document.addEventListener('click', function(e) {
  if (e.target.closest('.footer-menu .menu-item-has-children > a[href="#"]')) {
    e.preventDefault();
  }
});

// Escape closes the footer dropdown: it is held open by focus, so drop focus.
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape' && document.activeElement.closest('.footer-menu .menu-item-has-children')) {
    document.activeElement.blur();
  }
});
