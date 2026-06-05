// Função para aplicar o tema
function aplicarTema(theme) {
    const htmlElement = document.documentElement;
    htmlElement.setAttribute('data-bs-theme', theme);
    localStorage.setItem('theme', theme);
    
    // Atualiza todos os botões de toggle na página (pode haver mais de um)
    const themeToggleBtns = document.querySelectorAll('#themeToggle');
    themeToggleBtns.forEach(btn => {
        if (theme === 'dark') {
            btn.innerHTML = '<i class="bi bi-sun-fill text-warning"></i> Modo Claro';
            btn.classList.remove('btn-outline-secondary');
            btn.classList.add('btn-outline-light');
        } else {
            btn.innerHTML = '<i class="bi bi-moon-stars-fill text-dark"></i> Modo Escuro';
            btn.classList.remove('btn-outline-light');
            btn.classList.add('btn-outline-secondary');
        }
    });
}

// Sistema de Notificações Toast
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    const toastHtml = `
        <div class="toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0 shadow-lg mb-2" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body small fw-bold">
                    <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;
    const toastWrapper = document.createElement('div');
    toastWrapper.innerHTML = toastHtml;
    const toastElement = toastWrapper.firstElementChild;
    toastContainer.appendChild(toastElement);
    
    const bsToast = new bootstrap.Toast(toastElement, { delay: 3000 });
    bsToast.show();
    
    toastElement.addEventListener('hidden.bs.toast', () => {
        toastElement.remove();
    });
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    container.style.zIndex = '1080';
    document.body.appendChild(container);
    return container;
}

document.addEventListener('DOMContentLoaded', () => {
    // Recupera o tema salvo ou usa o padrão do sistema operacional
    const savedTheme = localStorage.getItem('theme') || 
        (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    
    // Aplica o tema inicial
    aplicarTema(savedTheme);

    // Ouvinte de clique global (delegação) para o botão de toggle
    document.addEventListener('click', (e) => {
        if (e.target.closest('#themeToggle')) {
            const currentTheme = document.documentElement.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            aplicarTema(newTheme);
        }
    });
});