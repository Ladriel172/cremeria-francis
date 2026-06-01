<?php
// ============================================================
// CREMERÍA FRANCIS — Helpers del sistema
// /helpers/helpers.php
// ============================================================

// ---------- Sesión segura ----------

function session_init(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => false, // true en producción con HTTPS
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function auth_check(): void
{
    session_init();
    if (empty($_SESSION['user_id'])) {
        redirect(APP_URL . '/index.php');
    }
    // Regenerar ID si expiró
    if (!empty($_SESSION['last_activity']) &&
        (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
        session_destroy();
        redirect(APP_URL . '/index.php?msg=session_expired');
    }
    $_SESSION['last_activity'] = time();
}

function auth_admin(): void
{
    auth_check();
    if (($_SESSION['user_rol'] ?? '') !== 'admin') {
        redirect(APP_URL . '/views/dashboard/index.php?msg=no_permission');
    }
}

function is_logged(): bool
{
    session_init();
    return !empty($_SESSION['user_id']);
}

function current_user(): array
{
    return [
        'id'     => $_SESSION['user_id']  ?? 0,
        'nombre' => $_SESSION['user_nombre'] ?? '',
        'rol'    => $_SESSION['user_rol']  ?? '',
    ];
}

// ---------- Redirección ----------

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

// ---------- Dinero ----------

function money(float $amount, string $symbol = '$'): string
{
    return $symbol . number_format($amount, 2, '.', ',');
}

// ---------- Fechas ----------

function fecha_es(string $date): string
{
    $meses = ['', 'enero','febrero','marzo','abril','mayo','junio',
              'julio','agosto','septiembre','octubre','noviembre','diciembre'];
    $ts = strtotime($date);
    return sprintf('%d de %s de %d', date('j', $ts), $meses[(int)date('n', $ts)], date('Y', $ts));
}

// ---------- Sanitización ----------

function clean(string $input): string
{
    return htmlspecialchars(trim($input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function clean_post(string $key, mixed $default = ''): mixed
{
    if (!isset($_POST[$key])) return $default;
    $val = trim($_POST[$key]);
    return is_numeric($default) ? (float)$val : clean($val);
}

function clean_get(string $key, mixed $default = ''): mixed
{
    if (!isset($_GET[$key])) return $default;
    return clean(trim($_GET[$key]));
}

// ---------- CSRF ----------

function csrf_token(): string
{
    session_init();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_validate(): bool
{
    session_init();
    $token = $_POST['csrf_token'] ?? '';
    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

// ---------- Flash messages ----------

function set_flash(string $type, string $msg): void
{
    session_init();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): ?array
{
    session_init();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ---------- Upload de imagen ----------

function upload_image(array $file, string $destination = UPLOADS_PATH): string|false
{
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > IMG_MAX_SIZE) return false;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, IMG_ALLOWED)) return false;

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_', true) . '.' . strtolower($ext);
    $fullpath = rtrim($destination, '/') . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $fullpath)) return false;

    return $filename;
}

// ---------- Generar folio de venta ----------

function generar_folio(): string
{
    return 'VTA-' . strtoupper(date('ymd')) . '-' . str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);
}

// ---------- Paginación ----------

function paginate(int $total, int $page, int $per_page = ITEMS_PER_PAGE): array
{
    $total_pages = (int)ceil($total / $per_page);
    $page        = max(1, min($page, $total_pages));
    $offset      = ($page - 1) * $per_page;
    return [
        'total'       => $total,
        'per_page'    => $per_page,
        'page'        => $page,
        'total_pages' => $total_pages,
        'offset'      => $offset,
    ];
}

// ---------- JSON response (para AJAX) ----------

function json_response(mixed $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ---------- Manejo de mensajes GET ----------

function msg_alert(string $key = 'msg'): string
{
    $msg  = clean_get($key);
    if (!$msg) return '';
    $map  = [
        'saved'           => ['success', 'Guardado correctamente.'],
        'deleted'         => ['success', 'Eliminado correctamente.'],
        'updated'         => ['success', 'Actualizado correctamente.'],
        'no_permission'   => ['warning', 'No tienes permiso para realizar esa acción.'],
        'session_expired' => ['warning', 'Tu sesión ha expirado. Inicia sesión nuevamente.'],
        'error'           => ['danger',  'Ocurrió un error. Intenta de nuevo.'],
    ];
    if (!isset($map[$msg])) return '';
    [$type, $text] = $map[$msg];
    return sprintf(
        '<div class="alert alert-dismissible fade show cf-alert cf-alert-%s" role="alert">
            <i class="bi bi-%s me-2"></i>%s
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
         </div>',
        $type,
        $type === 'success' ? 'check-circle' : ($type === 'danger' ? 'x-circle' : 'exclamation-triangle'),
        clean($text)
    );
}
