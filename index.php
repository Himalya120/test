<?php
/**
 * Hanief – front controller / router.
 */
declare(strict_types=1);

define('HANIEF_ROOT', __DIR__);
require HANIEF_ROOT . '/inc/bootstrap.php';
require_once HANIEF_ROOT . '/inc/errors.php';

/* ---------- Resolve route ---------- */
$route = trim((string)($_GET['r'] ?? ''), '/');
if ($route === '') {
    $path = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
    $path = rawurldecode($path);
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    $route = trim($path, '/');
}
$GLOBALS['ROUTE'] = $route;
$segments = $route === '' ? [] : explode('/', $route);
$adminSlug = admin_path();

/* ---------- Language switch ---------- */
if (($segments[0] ?? '') === 'lang') {
    set_lang($segments[1] ?? 'fa');
    $to = '/' . ltrim((string)($_GET['to'] ?? '/'), '/');
    $to = preg_replace('~/+~', '/', $to);
    if ($to === '' || $to[0] !== '/') {
        $to = '/';
    }
    redirect_url(base_path() . $to);
}

/* ---------- R4: /verify is a redirect only (no OTP pages exist) ---------- */
if ($route === 'verify') {
    $u = current_user();
    if ($u) {
        redirect(is_admin($u) ? admin_path() : 'panel/dashboard');
    }
    redirect('login');
}

/* ---------- Helper to dispatch ---------- */
function dispatch_routes(array $routes, string $route): void
{
    foreach ($routes as $re => $file) {
        if (preg_match($re, $route, $m)) {
            $params = array_slice($m, 1);
            $GLOBALS['routeParams'] = $params;
            $p1 = $params[0] ?? null;
            $p2 = $params[1] ?? null;
            require HANIEF_ROOT . '/' . $file;
            exit;
        }
    }
}

/* ---------- Admin area (hidden path) ---------- */
if ($segments && $segments[0] === $adminSlug) {
    $sub = implode('/', array_slice($segments, 1));
    $adminRoutes = [
        '~^$~'                                => 'pages/admin/dashboard.php',
        '~^dashboard$~'                       => 'pages/admin/dashboard.php',
        '~^in_person$~'                       => 'pages/admin/meetings.php',
        '~^attendance$~'                      => 'pages/admin/meetings.php',
        '~^users$~'                           => 'pages/admin/users.php',
        '~^users/(\d+)/title$~'               => 'pages/admin/user_title.php',
        '~^ceremonies$~'                      => 'pages/admin/tournaments.php',
        '~^tournaments$~'                     => 'pages/admin/tournaments.php',
        '~^tournaments/(\d+)$~'               => 'pages/admin/tournament.php',
        '~^ceremonies/(\d+)$~'                => 'pages/admin/tournament.php',
        '~^ceremonies/(\d+)/media$~'          => 'pages/admin/tournament_media.php',
        '~^tournaments/(\d+)/media$~'         => 'pages/admin/tournament_media.php',
        '~^ceremonies/(\d+)/media/(\d+)/delete$~' => 'pages/admin/tournament_media_delete.php',
        '~^tournaments/(\d+)/media/(\d+)/delete$~' => 'pages/admin/tournament_media_delete.php',
        '~^tournaments/(\d+)/questions$~'     => 'pages/admin/tournament_questions_post.php',
        '~^tournaments/(\d+)/status$~'        => 'pages/admin/tournament_status.php',
        '~^tournaments/(\d+)/delete$~'        => 'pages/admin/tournament_delete.php',
        '~^questions/(\d+)/delete$~'          => 'pages/admin/question_delete.php',
        '~^entries/(\d+)/(approve|reject)$~'  => 'pages/admin/entry_action.php',
        '~^events$~'                          => 'pages/admin/events.php',
        '~^events/(\d+)/home$~'               => 'pages/admin/event_home.php',
        '~^events/(\\d+)/week$~'                 => 'pages/admin/event_week.php',
        '~^events/(\d+)/category$~'           => 'pages/admin/event_category_set.php',
        '~^events/(\d+)/delete$~'             => 'pages/admin/event_delete.php',
        '~^support$~'                         => 'pages/admin/support.php',
        '~^support/(\d+)/reply$~'             => 'pages/admin/support_reply.php',
        '~^requests$~'                        => 'pages/admin/requests.php',
        '~^requests/(\d+)/(approve|reject)$~' => 'pages/admin/request_action.php',
        '~^meetings$~'                        => 'pages/admin/meetings.php',
        '~^meetings/in-person$~'              => 'pages/admin/in_person_meeting_save.php',
        '~^meetings/in-person/(\d+)$~'        => 'pages/admin/in_person_meeting.php',
        '~^meetings/in-person/(\d+)/attendance$~' => 'pages/admin/in_person_meeting_attendance.php',
        '~^meetings/in-person/(\d+)/delete$~' => 'pages/admin/in_person_meeting_delete.php',
        '~^meetings/(\d+)/delete$~'           => 'pages/admin/meeting_delete.php',
        '~^announcements$~'                   => 'pages/admin/announcements.php',
        '~^announcements/(\d+)/delete$~'      => 'pages/admin/announcement_delete.php',
        '~^classes$~'                         => 'pages/admin/classes.php',
        '~^classes/(\d+)$~'                   => 'pages/admin/class_room.php',
        '~^classes/(\d+)/api$~'               => 'pages/admin/class_api.php',
        '~^classes/(\d+)/end$~'               => 'pages/admin/class_end.php',
        '~^classes/(\d+)/delete$~'            => 'pages/admin/class_delete.php',
        '~^admins$~'                          => 'pages/admin/admins.php',
        '~^admins/(\d+)/update$~'             => 'pages/admin/admin_update.php',
        '~^admins/(\d+)/revoke$~'             => 'pages/admin/admin_revoke.php',
    ];
    // Chat management has been removed for now (it will return later, better).
    if ($sub === 'chat' || str_starts_with($sub, 'chat/')) {
        redirect(admin_path());
    }
    dispatch_routes($adminRoutes, $sub);
    render_error_page(404);
}

/* ---------- Public + user panel ---------- */
$routes = [
    '~^$~'                     => 'pages/public/home.php',
    '~^tournaments$~'          => 'pages/public/tournaments.php',
    '~^tournaments/(\d+)$~'    => 'pages/public/tournament.php',
    '~^events$~'               => 'pages/public/events.php',
    '~^support$~'              => 'pages/public/support.php',
    '~^support/thread$~'       => 'pages/public/support_thread.php',
    '~^login$~'                => 'pages/auth/login.php',
    '~^register$~'             => 'pages/auth/register.php',
    '~^logout$~'               => 'pages/auth/logout.php',
    '~^auth/username-check$~'  => 'pages/auth/username_check.php',
    '~^notice/dismiss$~'       => 'pages/notice_dismiss.php',
    '~^panel$~'                => 'pages/user/index.php',
    '~^panel/dashboard$~'      => 'pages/user/dashboard.php',
    '~^panel/ceremonies$~'     => 'pages/user/tournaments.php',
    '~^panel/meetings$~'       => 'pages/user/meetings.php',
    '~^panel/classes/(\d+)$~'  => 'pages/user/class_room.php',
    '~^panel/classes/(\d+)/api$~' => 'pages/user/class_api.php',
    '~^panel/announcements$~'  => 'pages/user/announcements.php',
    '~^panel/requests$~'       => 'pages/user/requests.php',
    '~^panel/tournaments$~'    => 'pages/user/tournaments.php',
    '~^panel/support$~'        => 'pages/user/support.php',
    '~^panel/profile$~'        => 'pages/user/profile.php',
];
// Chat is temporarily removed from the user panel; old links go to the dashboard.
if ($route === 'panel/chat') {
    redirect('panel/dashboard');
}
dispatch_routes($routes, $route);

render_error_page(404);
