<?php
/**
 * Security Helper - Proteção contra vulnerabilidades OWASP
 * Implementa: XSS, SQLi, CSRF
 */

// CSRF Token Generation and Validation
if (!function_exists('gerarTokenCSRF')) {
    function gerarTokenCSRF() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('validarTokenCSRF')) {
    function validarTokenCSRF($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['csrf_token']) || empty($token) || $token !== $_SESSION['csrf_token']) {
            http_response_code(403);
            die('<div class="alert alert-danger text-center m-3">Requisição inválida ou expirada (CSRF). Por favor, recarregue a página e tente novamente.</div>');
        }
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field() {
        echo '<input type="hidden" name="csrf" value="' . gerarTokenCSRF() . '">';
    }
}

// XSS Protection - Output encoding
if (!function_exists('safe')) {
    function safe($data) {
        return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
}

// Validar segurança de permissões no backend
if (!function_exists('verificarAdmin')) {
    function verificarAdmin() {
        if (!isset($_SESSION['usuario_tipo']) || $_SESSION['usuario_tipo'] !== 'admin') {
            http_response_code(403);
            die(json_encode(['erro' => 'Acesso negado']));
        }
    }
}

if (!function_exists('verificarLogadoBackend')) {
    function verificarLogadoBackend() {
        if (!isset($_SESSION['usuario_id'])) {
            http_response_code(401);
            die(json_encode(['erro' => 'Não autenticado']));
        }
    }
}

// Rate Limiting - Proteção contra força bruta
if (!function_exists('verificarRateLimit')) {
    function verificarRateLimit($chave, $limite = 5, $janela = 300) {
        // Se APCu não estiver disponível, usa sessão (fallback básico)
        if (!function_exists('apcu_fetch')) {
            $ip = $_SERVER['REMOTE_ADDR'];
            $chave_rate = "rate_limit_{$chave}_{$ip}";
            
            if (!isset($_SESSION[$chave_rate])) {
                $_SESSION[$chave_rate] = ['tentativas' => 1, 'expira' => time() + $janela];
                return true;
            }
            
            if (time() > $_SESSION[$chave_rate]['expira']) {
                $_SESSION[$chave_rate] = ['tentativas' => 1, 'expira' => time() + $janela];
                return true;
            }
            
            $_SESSION[$chave_rate]['tentativas']++;
            
            if ($_SESSION[$chave_rate]['tentativas'] > $limite) {
                http_response_code(429);
                die('<div class="alert alert-danger text-center">Muitas tentativas. Tente novamente em 5 minutos.</div>');
            }
            return true;
        }

        $ip = $_SERVER['REMOTE_ADDR'];
        $chave_rate = "rate_limit:{$chave}:{$ip}";
        $tentativas = apcu_fetch($chave_rate);
        
        if ($tentativas === false) {
            apcu_store($chave_rate, 1, $janela);
            return true;
        }
        
        if ($tentativas >= $limite) {
            http_response_code(429);
            die('<div class="alert alert-danger text-center">Muitas tentativas. Tente novamente em alguns minutos.</div>');
        }
        
        apcu_store($chave_rate, $tentativas + 1, $janela);
        return true;
    }
}

// Input Validation
if (!function_exists('validarEmail')) {
    function validarEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}

if (!function_exists('validarTelefone')) {
    function validarTelefone($telefone) {
        return preg_match('/^[\d\s\(\)\-\+]+$/', $telefone) && strlen($telefone) >= 8;
    }
}

if (!function_exists('validarData')) {
    function validarData($data) {
        $d = DateTime::createFromFormat('Y-m-d H:i', $data);
        return $d && $d->format('Y-m-d H:i') === $data;
    }
}

// Sanitização de entrada
if (!function_exists('sanitizarString')) {
    function sanitizarString($str) {
        return trim(strip_tags($str));
    }
}

if (!function_exists('sanitizarNumero')) {
    function sanitizarNumero($num) {
        return filter_var($num, FILTER_VALIDATE_FLOAT) ?: 0;
    }
}
?>
