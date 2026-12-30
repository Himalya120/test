<?php
/**
 * Tournament question helpers.
 */
defined('HANIEF_ROOT') || exit;

function question_type_label(string $type): string
{
    return match ($type) {
        'mcq' => t('adm_q_mcq'),
        'text' => t('adm_q_text'),
        'image_mcq' => t('adm_q_image_mcq'),
        'link' => t('adm_q_link'),
        default => $type,
    };
}

function question_options(array $q): array
{
    $opts = json_decode((string)($q['options'] ?? '[]'), true);
    return is_array($opts) ? $opts : [];
}

/**
 * Ceremony plain questions may carry an optional «کادر توضیح نوشتن» hint
 * (stored as {"hint":"..."} in the options column).
 */
function question_hint(array $q): string
{
    $raw = (string)($q['options'] ?? '');
    if ($raw === '') {
        return '';
    }
    $opts = json_decode($raw, true);
    if (is_array($opts) && isset($opts['hint']) && is_string($opts['hint'])) {
        return trim($opts['hint']);
    }
    return '';
}

/**
 * Render a user's answer to a question (HTML).
 */
function render_answer(array $q, $answer): string
{
    $type = (string)$q['type'];
    if ($answer === null || $answer === '') {
        return '<span class="muted">—</span>';
    }
    if ($type === 'mcq') {
        $opts = question_options($q);
        $text = $opts[(int)$answer] ?? (string)$answer;
        return e(is_array($text) ? ($text['text'] ?? '') : $text);
    }
    if ($type === 'image_mcq') {
        $opts = question_options($q);
        $o = $opts[(int)$answer] ?? null;
        if (!is_array($o)) {
            return '<span class="muted">—</span>';
        }
        $html = e($o['text'] ?? '');
        if (!empty($o['image'])) {
            $html .= '<img src="' . e(upload_url($o['image'])) . '" alt="">';
        }
        return $html;
    }
    if ($type === 'link') {
        $url = (string)$answer;
        return '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer">' . e($url) . '</a>';
    }
    return nl2br(e((string)$answer));
}
