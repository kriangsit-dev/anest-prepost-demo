
document.addEventListener('DOMContentLoaded', function () {
  const logo = document.querySelector('.login-logo');

  function updateThemeClass() {
    const theme = localStorage.getItem('theme') || 'light';
    document.body.classList.toggle('dark-theme', theme === 'dark');
    updateBackgroundImage();
    updateCardTheme();
    updateLogo();
  }

  function updateBackgroundImage() {
    const theme = localStorage.getItem('theme') || 'light';
    if (theme === 'dark') {
      document.body.style.backgroundImage = "url('../images/logindark.jpg')";
    } else {
      document.body.style.backgroundImage = "url('../images/loginp.png')";
    }
  }

  function updateCardTheme() {
    const card = document.querySelector('.card');
    if (!card) return;
    const theme = localStorage.getItem('theme') || 'light';
    if (theme === 'dark') {
      card.classList.add('dark');
    } else {
      card.classList.remove('dark');
    }
  }

  function updateLogo() {
    const theme = localStorage.getItem('theme') || 'light';
    if (logo) {
      logo.src = theme === 'dark' ? '../images/logo_login.png' : '../images/logo_login.png';
    }
  }

  window.toggleTheme = function () {
    const currentTheme = localStorage.getItem('theme') || 'light';
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    localStorage.setItem('theme', newTheme);
    updateThemeClass();
  };

  updateThemeClass();
});