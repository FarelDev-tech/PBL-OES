<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrfField(): string
{
    return csrf_field();
}

function verifyCsrfToken(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function requireCsrf(): void
{
    if (!verifyCsrfToken()) {
        http_response_code(403);
        die('Permintaan ditolak: Token keamanan (CSRF) tidak valid atau sesi telah berakhir.');
    }
}

function verifyCsrfOrDie(): void
{
    requireCsrf();
}

// Token sekali pakai (idempotency) untuk mencegah double-submit / duplikasi data saat jaringan lemot atau refresh
function generateSubmitToken(string $scope = 'default'): string
{
    if (!isset($_SESSION['submit_tokens']) || !is_array($_SESSION['submit_tokens'])) {
        $_SESSION['submit_tokens'] = [];
    }
    if (!isset($_SESSION['submit_tokens'][$scope]) || !is_array($_SESSION['submit_tokens'][$scope])) {
        $_SESSION['submit_tokens'][$scope] = [];
    }

    $token = bin2hex(random_bytes(16));
    $_SESSION['submit_tokens'][$scope][$token] = time();

    if (count($_SESSION['submit_tokens'][$scope]) > 30) {
        $_SESSION['submit_tokens'][$scope] = array_slice($_SESSION['submit_tokens'][$scope], -30, null, true);
    }

    return $token;
}

function submitTokenField(string $scope = 'default'): string
{
    $token = generateSubmitToken($scope);
    return '<input type="hidden" name="submit_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function consumeSubmitToken(string $scope = 'default', ?string $token = null): bool
{
    $submitted = trim((string) ($token ?? ($_POST['submit_token'] ?? '')));
    if ($submitted === '') {
        return false;
    }

    if (empty($_SESSION['submit_tokens'][$scope]) || !is_array($_SESSION['submit_tokens'][$scope])) {
        return false;
    }

    if (!isset($_SESSION['submit_tokens'][$scope][$submitted])) {
        return false;
    }

    unset($_SESSION['submit_tokens'][$scope][$submitted]);
    return true;
}

