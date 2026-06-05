<?php
/**
 * Função helper para adicionar CSRF token a formulários
 * Use: <?php csrf_field(); ?>
 */
if (!function_exists('csrf_field')) {
    function csrf_field() {
        require_once 'config/security.php';
        $token = gerarTokenCSRF();
        echo '<input type="hidden" name="csrf" value="' . $token . '">';
    }
}

/**
 * Validar e sanitizar entrada POST
 */
if (!function_exists('validarPost')) {
    function validarPost($nome, $tipo = 'string') {
        if (!isset($_POST[$nome])) {
            return null;
        }
        
        $valor = $_POST[$nome];
        
        switch($tipo) {
            case 'email':
                return filter_var($valor, FILTER_VALIDATE_EMAIL) ?: null;
            case 'int':
                return filter_var($valor, FILTER_VALIDATE_INT) ?: null;
            case 'float':
                return filter_var($valor, FILTER_VALIDATE_FLOAT) ?: null;
            case 'string':
                return sanitizarString($valor);
            default:
                return null;
        }
    }
}

/**
 * Função safe() exportada como global para proteção XSS
 * Se já estiver definida em security.php, não redeclara
 */
if (!function_exists('safe')) {
    function safe($data) {
        return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Alias esc() para a função safe()
 */
if (!function_exists('esc')) {
    function esc($data) {
        return safe($data);
    }
}

// Helper para mensagens de erro
if (!function_exists('alertaErro')) {
    function alertaErro($mensagem) {
        return "<script>document.addEventListener('DOMContentLoaded', () => { showToast('" . addslashes($mensagem) . "', 'danger'); });</script>";
    }
}

// Helper para mensagens de sucesso
if (!function_exists('alertaSucesso')) {
    function alertaSucesso($mensagem) {
        return "<script>document.addEventListener('DOMContentLoaded', () => { showToast('" . addslashes($mensagem) . "', 'success'); });</script>";
    }
}

// Helper para mensagens de aviso
if (!function_exists('alertaAviso')) {
    function alertaAviso($mensagem) {
        return '<div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-info-circle me-2"></i>' . safe($mensagem) . '
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    }
}
?>
