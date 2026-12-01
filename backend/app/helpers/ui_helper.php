<?php
/**
 * Komponen UI Reusable KOPMA Polinela
 * Memecah markup berulang (empty state, stat card, chart skeleton, thumbnail, badge stok).
 */

declare(strict_types=1);

/**
 * Render blok empty state terstandar dengan ikon, pesan, dan CTA opsional.
 *
 * @param array{
 *   icon?: string,
 *   icon_class?: string,
 *   title: string,
 *   desc?: string,
 *   compact?: bool,
 *   cta_label?: string,
 *   cta_href?: string,
 *   cta_modal?: string,
 *   cta_dismiss?: string,
 *   cta_icon?: string,
 *   cta_class?: string,
 *   skeleton_target?: string,
 *   skeleton_hide?: string
 * } $opts
 */
function render_empty_state(array $opts): string
{
    $icon = htmlspecialchars((string)($opts['icon'] ?? 'bi-inbox'), ENT_QUOTES, 'UTF-8');
    $iconClass = htmlspecialchars((string)($opts['icon_class'] ?? ''), ENT_QUOTES, 'UTF-8');
    $title = htmlspecialchars((string)($opts['title'] ?? 'Belum ada data'), ENT_QUOTES, 'UTF-8');
    $desc = htmlspecialchars((string)($opts['desc'] ?? ''), ENT_QUOTES, 'UTF-8');
    $compactClass = !empty($opts['compact']) ? ' empty-state-compact' : '';

    $ctaHtml = '';
    if (!empty($opts['cta_label'])) {
        $ctaLabel = htmlspecialchars((string)$opts['cta_label'], ENT_QUOTES, 'UTF-8');
        $ctaClass = htmlspecialchars((string)($opts['cta_class'] ?? 'btn btn-outline-secondary btn-sm'), ENT_QUOTES, 'UTF-8');
        $ctaIconHtml = !empty($opts['cta_icon'])
            ? '<i class="bi ' . htmlspecialchars((string)$opts['cta_icon'], ENT_QUOTES, 'UTF-8') . ' me-1"></i>'
            : '';

        if (!empty($opts['cta_href'])) {
            $href = htmlspecialchars((string)$opts['cta_href'], ENT_QUOTES, 'UTF-8');
            $skelAttrs = '';
            if (!empty($opts['skeleton_target'])) {
                $skelAttrs .= ' data-skeleton-target="' . htmlspecialchars((string)$opts['skeleton_target'], ENT_QUOTES, 'UTF-8') . '"';
            }
            if (!empty($opts['skeleton_hide'])) {
                $skelAttrs .= ' data-skeleton-hide="' . htmlspecialchars((string)$opts['skeleton_hide'], ENT_QUOTES, 'UTF-8') . '"';
            }
            $ctaHtml = "<a href=\"{$href}\" class=\"{$ctaClass}\"{$skelAttrs}>{$ctaIconHtml}{$ctaLabel}</a>";
        } elseif (!empty($opts['cta_modal'])) {
            $target = htmlspecialchars((string)$opts['cta_modal'], ENT_QUOTES, 'UTF-8');
            $ctaHtml = "<button type=\"button\" class=\"{$ctaClass}\" data-bs-toggle=\"modal\" data-bs-target=\"{$target}\">{$ctaIconHtml}{$ctaLabel}</button>";
        } elseif (!empty($opts['cta_dismiss'])) {
            $dismiss = htmlspecialchars((string)$opts['cta_dismiss'], ENT_QUOTES, 'UTF-8');
            $ctaHtml = "<button type=\"button\" class=\"{$ctaClass}\" data-bs-dismiss=\"{$dismiss}\">{$ctaIconHtml}{$ctaLabel}</button>";
        }
    }

    $descHtml = $desc !== '' ? "<p class=\"empty-state-desc\">{$desc}</p>" : '';
    return <<<HTML
<div class="empty-state{$compactClass}">
    <div class="empty-state-icon {$iconClass}">
        <i class="bi {$icon}"></i>
    </div>
    <div class="empty-state-title">{$title}</div>
    {$descHtml}
    {$ctaHtml}
</div>
HTML;
}

/**
 * Render kartu statistik dashboard (KPI Card).
 *
 * @param array{
 *   label: string,
 *   value: string,
 *   icon: string,
 *   value_class?: string,
 *   meta_left?: string,
 *   meta_right_html?: string,
 *   col_class?: string
 * } $opts
 */
function render_stat_card(array $opts): string
{
    $colClass = htmlspecialchars((string)($opts['col_class'] ?? 'col-sm-6 col-xl-3'), ENT_QUOTES, 'UTF-8');
    $label = htmlspecialchars((string)$opts['label'], ENT_QUOTES, 'UTF-8');
    $value = htmlspecialchars((string)$opts['value'], ENT_QUOTES, 'UTF-8');
    $icon = htmlspecialchars((string)$opts['icon'], ENT_QUOTES, 'UTF-8');
    $valueClass = htmlspecialchars((string)($opts['value_class'] ?? 'text-body'), ENT_QUOTES, 'UTF-8');
    $metaLeft = htmlspecialchars((string)($opts['meta_left'] ?? ''), ENT_QUOTES, 'UTF-8');
    $metaRightHtml = (string)($opts['meta_right_html'] ?? '');

    return <<<HTML
<div class="{$colClass}">
    <div class="card card-stat h-100">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="text-muted small fw-medium">{$label}</span>
                <span class="stat-icon"><i class="bi {$icon}"></i></span>
            </div>
            <div class="fs-4 fw-semibold {$valueClass} tabular-nums mb-1">{$value}</div>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small text-muted">
                <span>{$metaLeft}</span>
                {$metaRightHtml}
            </div>
        </div>
    </div>
</div>
HTML;
}

/**
 * Render placeholder skeleton untuk container Chart.js.
 *
 * @param int[] $barHeights Persentase tinggi batang skeleton
 */
function render_chart_skeleton(string $type = 'bar', array $barHeights = [38, 62, 48, 76, 54, 88, 70]): string
{
    if ($type === 'doughnut') {
        return <<<HTML
<div class="chart-skeleton align-items-center justify-content-center" aria-hidden="true">
    <span class="skeleton rounded-circle" style="width: 148px; height: 148px;"></span>
</div>
HTML;
    }

    $bars = '';
    foreach ($barHeights as $h) {
        $safeH = max(10, min(100, (int)$h));
        $bars .= "<span class=\"skeleton chart-skeleton-bar\" style=\"height: {$safeH}%;\"></span>";
    }
    return "<div class=\"chart-skeleton\" aria-hidden=\"true\">{$bars}</div>";
}

/**
 * Render thumbnail produk ukuran tabel admin (dengan fallback ikon).
 */
function render_product_thumb(?string $foto, string $alt, int $sizePx = KOPMA_THUMB_SIZE_PX): string
{
    $safeAlt = htmlspecialchars($alt, ENT_QUOTES, 'UTF-8');
    if (!empty($foto)) {
        $url = htmlspecialchars(get_upload_url($foto), ENT_QUOTES, 'UTF-8');
        return "<img src=\"{$url}\" alt=\"{$safeAlt}\" loading=\"lazy\" class=\"rounded border bg-body-secondary p-1 flex-shrink-0\" style=\"width: {$sizePx}px; height: {$sizePx}px; object-fit: contain;\">";
    }
    return "<div class=\"rounded bg-body-secondary border d-flex align-items-center justify-content-center text-muted flex-shrink-0\" style=\"width: {$sizePx}px; height: {$sizePx}px;\"><i class=\"bi bi-box-seam fs-5\"></i></div>";
}

/**
 * Render badge status ketersediaan stok produk.
 */
function render_produk_stok_badge(int $totalStok, int $stokMinimum): string
{
    if ($totalStok <= 0) {
        return '<span class="badge badge-soft-danger tabular-nums">Habis</span>';
    }
    if ($totalStok <= $stokMinimum) {
        return "<span class=\"badge badge-soft-warning tabular-nums\">{$totalStok} (Kritis)</span>";
    }
    return "<span class=\"badge badge-soft-success tabular-nums\">{$totalStok}</span>";
}

