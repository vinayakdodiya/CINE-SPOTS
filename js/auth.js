/**
 * CineSpots - Session Logout Helper
 * Authentication is handled server-side via PHP sessions and MySQL (auth.php / db.php).
 */

const CineAuth = (function () {
  function getRootRelativePath() {
    const path = window.location.pathname.replace(/\\/g, '/');
    if (path.includes('/admin/') || path.includes('/provider/') || path.includes('/pages/')) {
      return '../';
    }
    return './';
  }

  function logout() {
    window.location.href = getRootRelativePath() + 'pages/logout.php';
  }

  return { logout };
})();

const CineCitySelector = (function () {
  const storageKey = 'cinespots_selected_city';

  function initializeSelector(selector) {
    const label = selector.querySelector('.selected-city-label');
    if (!label) return;
    const options = Array.from(selector.querySelectorAll('[data-city]'));
    let savedCity = '';

    try {
      savedCity = localStorage.getItem(storageKey) || '';
    } catch (_) {
      savedCity = '';
    }

    function selectCity(city, persist) {
      const option = options.find((item) => item.dataset.city === city);
      if (!option) return;

      label.textContent = city;
      selector.querySelector('.location-selector-btn').setAttribute(
        'aria-label',
        'Selected city: ' + city
      );
      options.forEach((item) => {
        item.classList.toggle('active', item === option);
        item.classList.toggle('fw-bold', item === option);
      });

      if (persist) {
        try {
          localStorage.setItem(storageKey, city);
        } catch (_) {
          // Selection still works for this page if browser storage is unavailable.
        }
      }
    }

    options.forEach((option) => {
      option.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        selectCity(option.dataset.city, true);

        if (window.bootstrap && window.bootstrap.Dropdown) {
          const toggle = selector.querySelector('.dropdown-toggle');
          const dropdown = window.bootstrap.Dropdown.getOrCreateInstance(toggle);
          dropdown.hide();
        }
      });
    });

    selectCity(savedCity || 'Mumbai', false);
  }

  function initialize() {
    document.querySelectorAll('.city-selector').forEach(initializeSelector);
  }

  return { initialize };
})();

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', CineCitySelector.initialize);
} else {
  CineCitySelector.initialize();
}
