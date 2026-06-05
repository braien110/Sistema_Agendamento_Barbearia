// Simulação de verificação de permissão
document.addEventListener('DOMContentLoaded', () => {
    // Simulando que o usuário logado atual é um colaborador ('funcionario')
    // Mude para 'admin' para ver tudo liberado
    const usuarioLogado = { tipo: 'funcionario' }; 

    if (usuarioLogado.tipo === 'funcionario') {
        // Esconde itens de menu financeiros
        document.querySelectorAll('.flex-financeiro, [href="financeiro.html"]').forEach(elemento => {
            elemento.classList.add('ocultar-financeiro');
        });

        // Se ele tentar estar na index (Dashboard), esconde os cards de faturamento e lucro
        const cardsFinanceiros = document.querySelectorAll('.card.text-bg-success, .card.text-bg-danger, .card.text-bg-primary');
        cardsFinanceiros.forEach(card => {
            const containerCard = card.closest('.col-md-4');
            if (containerCard) containerCard.classList.add('ocultar-financeiro');
        });
    }
});