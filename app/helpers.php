<?php
// app/helpers.php

function renderStatCard(array $card): void
{
    $title    = $card['title'] ?? '';
    $value    = $card['value'] ?? '0';
    $icon     = $card['icon'] ?? 'bi-bar-chart';
    $color    = $card['color'] ?? 'primary';
    $subtitle = $card['subtitle'] ?? null;
    $href     = $card['href'] ?? null;

    $componentPath = dirname(__DIR__) . '/resources/views/components/stat_card.php';

    if (!is_file($componentPath)) {
        error_log("Missing stat_card component at: {$componentPath}");
        return;
    }

    include $componentPath;
}
