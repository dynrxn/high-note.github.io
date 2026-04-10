function iniDarkMode() {
    const savedMode = localStorage.getItem('darkMode');
    if (savedMode === 'enabled') {
        document.documentElement.classList.add('dark-mode');
        updateToggleIcon(true);
    } else {
        document.documentElement.classList.remove('dark-mode');
        updateToggleIcon(false);
    }
}

function toggleDarkMode() {
    const html = document.documentElement;

    if (html.classList.contains('dark-mode')) {
        html.classList.remove('dark-mode');
        localStorage.setItem('darkMode', 'disabled');
        updateToggleIcon(false);
    } else {
        html.classList.add('dark-mode');
        localStorage.setItem('darkMode', 'enabled');
        updateToggleIcon(true);
    }
}

function updateToggleIcon(isDark) {
    const button = document.getElementById('darkModeToggle');
    if (button) {
        if (isDark) {
            button.innerHTML = '<i class="fas fa-sun"></i>';
        } else {
            button.innerHTML = '<i class="fas fa-moon"></i>';
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    initDarkMode();

    const toggleBtn = document.getElementById('darkModeToggle');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', toggleDarkMode);
    }
});