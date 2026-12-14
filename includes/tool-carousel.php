<?php
/**
 * Faiq Imran Portfolio — Free Tools / Free Games carousels.
 *
 * The tools table has no category field, so games are recognised
 * by slug. Everything else is a tool. Each section renders its own
 * horizontal carousel (4 cards visible on desktop, arrows scroll
 * one page); one search box above both sections filters across
 * them (see assets/js/main.js).
 */

declare(strict_types=1);

/** Slugs that belong in the Free Games section. */
function fp_game_slugs(): array
{
    return ['flappy-bird', 'tic-tac-toe', 'teen-goti'];
}

/**
 * Split the tools list into [tools, games], keeping sort order.
 *
 * @param array<int,array<string,mixed>> $tools
 * @return array{0:array<int,array<string,mixed>>,1:array<int,array<string,mixed>>}
 */
function fp_split_tools_games(array $tools): array
{
    $games = [];
    $rest  = [];
    foreach ($tools as $tool) {
        if (in_array((string) ($tool['slug'] ?? ''), fp_game_slugs(), true)) {
            $games[] = $tool;
        } else {
            $rest[] = $tool;
        }
    }
    return [$rest, $games];
}

/** One tool/game card slide. $inline = home page button, else link. */
function fp_tool_card(array $tool, bool $inline): string
{
    $slug  = (string) ($tool['slug'] ?? '');
    $title = (string) ($tool['title'] ?? '');
    $desc  = (string) ($tool['description'] ?? '');

    $ribbon = '';
    if (!empty($tool['ribbon_text'])) {
        $style = !empty($tool['ribbon_color'])
            ? ' style="background:' . e((string) $tool['ribbon_color']) . '"'
            : '';
        $class = $inline ? 'card-ribbon card-ribbon--diagonal' : 'card-ribbon';
        $ribbon = '<div class="' . $class . '"' . $style . '>' . e((string) $tool['ribbon_text']) . '</div>';
    }

    if (!empty($tool['cover_path'])) {
        $image = '<img class="fp-card-img" src="/' . e(ltrim((string) $tool['cover_path'], '/'))
            . '" alt="' . e($title) . '" loading="lazy">';
    } else {
        $image = '<div class="fp-card-img d-flex align-items-center justify-content-center" '
            . 'style="background:linear-gradient(140deg,#1E293B,#0F172A);color:#6EE7B7;'
            . 'font-family:var(--font-head);font-size:1.4rem;">' . e($title) . '</div>';
    }

    $action = $inline
        ? '<button type="button" class="btn btn-emerald btn-sm" data-tool="' . e($slug) . '">Open Tool</button>'
        : '<a href="/tool.php?slug=' . e($slug) . '" class="btn btn-emerald btn-sm">Open Tool</a>';

    return '<div class="tools-slide" data-search="' . e(strtolower($title . ' ' . $desc)) . '">'
        . '<article class="fp-card' . ($inline ? ' reveal' : '') . '">'
        . '<div class="fp-card-img-wrap">' . $ribbon . $image . '</div>'
        . '<div class="fp-card-body"><h3>' . e($title) . '</h3>'
        . ($desc !== '' ? '<p>' . e($desc) . '</p>' : '')
        . '<div class="fp-card-actions">' . $action . '</div>'
        . '</div></article></div>';
}

/**
 * One carousel section (heading + arrows + track).
 *
 * @param array<int,array<string,mixed>> $items
 */
function fp_tools_section(string $headingHtml, array $items, bool $inline): string
{
    if ($items === []) {
        return '';
    }
    $cards = '';
    foreach ($items as $tool) {
        $cards .= fp_tool_card($tool, $inline);
    }
    return '<div class="tools-section">'
        . '<h3 class="tools-section-title">' . $headingHtml . '</h3>'
        . '<div class="tools-carousel-wrap">'
        . '<button type="button" class="tools-arrow tools-arrow-prev" aria-label="Previous">'
        . '&#8249;</button>'
        . '<div class="tools-grid">' . $cards . '</div>'
        . '<button type="button" class="tools-arrow tools-arrow-next" aria-label="Next">'
        . '&#8250;</button>'
        . '</div></div>';
}

/**
 * Search box plus Free Tools and Free Games sections.
 *
 * @param array<int,array<string,mixed>> $tools
 */
function fp_tools_browser(array $tools, bool $inline): string
{
    [$onlyTools, $games] = fp_split_tools_games($tools);
    return '<div class="tools-browser">'
        . '<div class="tools-toolbar">'
        . '<input type="search" class="form-control tools-search" '
        . 'placeholder="Search your tool here" aria-label="Search tools and games">'
        . '</div>'
        . fp_tools_section('Free <span class="accent">Tools</span>', $onlyTools, $inline)
        . fp_tools_section('Free <span class="accent">Games</span>', $games, $inline)
        . '<p class="tools-no-match" hidden>No tool found. Please try another word.</p>'
        . '</div>';
}
