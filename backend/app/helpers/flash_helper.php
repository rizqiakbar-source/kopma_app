<?php
/**
 * Helper Pesan Kilat (Flash Messages)
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

/**
 * Atur notifikasi flash baru
 * @param string $type success | danger | warning | info
 * @param string $message Pesan yang akan ditampilkan
 */
function set_flash(string $type, string $message): void
{
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message
    ];
}

/**
 * Ambil dan hapus seluruh pesan flash
 */
function get_flash(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Render notifikasi flash sebagai HTML alert Bootstrap 5
 */
function render_flash(): string
{
    $messages = get_flash();
    if (empty($messages)) {
        return '';
    }

    $html = '<div class="flash-messages mb-3">';
    foreach ($messages as $flash) {
        $type = htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8');
        $msg  = htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8');

        $icon = match($type) {
            'success' => 'bi-check-circle-fill',
            'danger'  => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-diamond-fill',
            default   => 'bi-info-circle-fill'
        };

        $html .= sprintf(
            '<div class="alert alert-%s alert-dismissible fade show d-flex align-items-center shadow-sm" role="alert" data-flash-type="%s" data-flash-msg="%s">
                <i class="bi %s me-2 fs-5"></i>
                <div class="flex-grow-1">%s</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>',
            $type,
            $type,
            $msg,
            $icon,
            $msg
        );
    }
    $html .= '</div>';
    return $html;
}

