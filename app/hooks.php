<?php
declare(strict_types=1);

$GLOBALS['WW_ACTIONS'] = [];
$GLOBALS['WW_FILTERS'] = [];

function add_action(string $tag, callable $callback, int $priority = 10): void
{
    $GLOBALS['WW_ACTIONS'][$tag][] = ['cb' => $callback, 'prio' => $priority];
}

function do_action(string $tag, mixed ...$args): void
{
    if (empty($GLOBALS['WW_ACTIONS'][$tag])) {
        return;
    }
    $items = $GLOBALS['WW_ACTIONS'][$tag];
    usort($items, fn($a, $b) => $a['prio'] <=> $b['prio']);
    foreach ($items as $item) {
        call_user_func_array($item['cb'], $args);
    }
}

function add_filter(string $tag, callable $callback, int $priority = 10): void
{
    $GLOBALS['WW_FILTERS'][$tag][] = ['cb' => $callback, 'prio' => $priority];
}

function apply_filters(string $tag, mixed $value, mixed ...$args): mixed
{
    if (empty($GLOBALS['WW_FILTERS'][$tag])) {
        return $value;
    }
    $items = $GLOBALS['WW_FILTERS'][$tag];
    usort($items, fn($a, $b) => $a['prio'] <=> $b['prio']);
    foreach ($items as $item) {
        $value = call_user_func_array($item['cb'], array_merge([$value], $args));
    }
    return $value;
}
