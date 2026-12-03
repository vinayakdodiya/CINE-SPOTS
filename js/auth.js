/**
 * CineSpots - Authentication Handler
 */

const CineAuth = (function () {
  const ACCOUNTS = [
    {
      role: 'admin',
      email: 'admin@gmail.com',
      password: 'admin@123',
      name: 'Sarah Jenkins',
      title: 'Super Admin',
      avatar: 'SJ',
      avatarBg: '#fdf2f8',
      avatarColor: '#be185d',
      redirectNative: 'admin/dashboard.php'
    },
    {
      role: 'provider',
      email: 'provider@gmail.com',
      password: 'provider@123',
      name: 'Marcus Vance',
      title: 'Cinema Partner',
      avatar: 'MV',
      avatarBg: '#eff6ff',
      avatarColor: '#1d4ed8',
      redirectNative: 'provider/dashboard.php'
    },
    {
      role: 'user',
      email: 'user@gmail.com',
      password: 'user@123',
      name: 'Rahul Sharma',
      title: 'Customer Patron',
      avatar: 'RS',
      avatarBg: '#fef2f2',
      avatarColor: '#e11d48',
      redirectNative: 'index.php'
    }
  ];

  function getRootRelativePath() {
    const path = window.location.pathname.replace(/\\/g, '/');
    if (path.includes('/admin/') || path.includes('/provider/') || path.includes('/pages/')) {
      return '../';
    }
    return './';
  }

  function getCurrentUser() {
    try {
      const stored = localStorage.getItem('cinespots_user') || sessionStorage.getItem('cinespots_user');
      return stored ? JSON.parse(stored) : null;
    } catch (e) {
      return null;
    }
  }

  function logout() {
    try {
      localStorage.removeItem('cinespots_user');
      sessionStorage.removeItem('cinespots_user');
      localStorage.removeItem('cinespots_provider_active_cinema');
    } catch (e) { }
    const root = getRootRelativePath();
    window.location.href = root + 'pages/logout.php';
  }

  return {
    accounts: ACCOUNTS,
    getCurrentUser: getCurrentUser,
    logout: logout
  };
})();
