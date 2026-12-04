<?
# This is where photos are served from (in my case, it is a fake directory mounted with rawfs, containing jpeg files)
$photos_dir = "/volume1/photo";

# This is where photo listings are taken from (in my case, it is the real location of raw CR2 files)
# Can be the same as $photos_dir if you don't use rawfs
$photos_list_dir = "/volume1/Photos";

# Listing and serving of videos
$videos_dir = "/volume1/video";

# Location of exiv2 tool for getting of photo metadata
$exiv2 = "exiv2";

# Location of ffmpeg tool for photo-to-video conversion (photov.php) and video metadata (video_meta.php)
# Since DSM 7.2.2 the built-in ffmpeg has no video acceleration, so the ffmpeg package from SynoCommunity is required
$ffmpeg = "/usr/local/bin/ffmpeg8";

# If defined, some php scripts will require specifying an access token
$access_token = trim(file("$photos_list_dir/php-access-token.txt")[0]);

# The file where red/green/blue marks are written for later processing when user pressed F1-F3
# This file must be writable by web server
$marks_file = "$photos_list_dir/marks.txt";

# If defined, requests will be allowed only from these hosts (comma-separated)
$allowed_hosts = '';

$origin = $_SERVER['HTTP_ORIGIN'] ?? null;
if ($origin) {
	$origin_host = preg_replace('/^https?:\/\//', '', $origin);
	if ($allowed_hosts && strpos($allowed_hosts, $origin_host) === false) forbidden();
	header('Access-Control-Allow-Origin: '.$origin);
}

$host = $_SERVER['HTTP_HOST'];
if ($allowed_hosts && strpos($allowed_hosts, $host) === false) forbidden();

# Helper functions

function ensure_safe($path) {
    global $photos_dir, $photos_list_dir, $videos_dir;
    $canonical = realpath($path);
    if (!$canonical) not_found($path);
    if (strpos($canonical, $photos_dir) !== 0 &&
        strpos($canonical, $photos_list_dir) !== 0 &&
        strpos($canonical, $videos_dir) !== 0)
        forbidden();
    return $canonical;
}

# Parses a dir query like "prefix1+prefix2-exclude" into include prefixes and excluded substrings,
# e.g. "2024+2025+2026-Turkey" means folders starting with 2024 or 2025 or 2026, but not containing Turkey.
function parse_dirs($dir) {
    $includes = [];
    $excludes = [];
    foreach (explode('+', $dir) as $part) {
        $segments = explode('-', $part);
        $include = array_shift($segments);
        if ($include !== '') $includes[] = $include;
        foreach ($segments as $exclude)
            if ($exclude !== '') $excludes[] = $exclude;
    }
    return [$includes, $excludes];
}

function is_excluded($path, $excludes) {
    foreach ($excludes as $exclude)
        if (strpos($path, $exclude) !== false) return true;
    return false;
}

function check_access() {
    global $access_token;
    if ($access_token && $access_token != ($_GET['accessToken'] ?? ''))
        forbidden();
}

function forbidden() {
    header("HTTP/1.1 403 Forbidden");
    echo "Forbidden";
    exit;
}

function not_found($path) {
    header("HTTP/1.1 404 Not Found");
    echo "Not Found ".$path;
    exit;
}
