<?
# This will convert photo to 4k 1-frame video, because it's currently the only way to render photos at
# 4k resolution on Chromecast/Android TV
include 'config.php';

$file = $_GET['file'];
$path = ensure_safe("$photos_dir/$file");
$style = $_GET['style'] ?? null;
$preload = $_GET['preload'] ?? false;

# H.264 4:2:0 requires even dimensions, while the receiver sends rounded screen sizes, which can be odd
function even_size($value, $default) {
  $value = (int)$value;
  return $value > 1 ? $value - $value % 2 : $default;
}

$w = even_size($_GET['w'] ?? null, 3180);
$h = even_size($_GET['h'] ?? null, 2160);

$outfile = sys_get_temp_dir().'/img2mp4$'.str_replace('/', '$', $file).".$w:$h.mp4";

function video_command($path, $outfile, $w, $h, $style) {
  global $ffmpeg, $exiv2;

  $exif_orientation = exec("$exiv2 -q -g Exif.Image.Orientation -Pv '$path'");
  $transpose = "";
  if ($exif_orientation == 6) $transpose = "transpose=1,";
  else if ($exif_orientation == 8) $transpose = "transpose=2,";
  else if ($exif_orientation == 3) $transpose = "transpose=1,transpose=1,";

  if ($style == 'fill')
    $scale = "-filter_complex '[0]{$transpose}scale=$w:$h,setsar=1,boxblur=20:20[b];[0]{$transpose}scale=-1:{$h}[v];[b][v]overlay=(W-w)/2'";
  else
    $scale = "-vf {$transpose}scale=w=$w:h=$h:force_original_aspect_ratio=decrease,pad='width=ceil(iw/2)*2:height=ceil(ih/2)*2'";

  $codec = "-vcodec libx264 -profile:v high -crf 22 -tune stillimage -preset ultrafast -pix_fmt yuv420p";

  return "$ffmpeg -hide_banner -y -noautorotate -i '$path' $codec $scale -r 1 -f mp4 '$outfile'";
}

# Converts photo to video unless it already exists, serializing parallel requests for the same photo.
# Returns the executed command, or null if there was nothing to convert
function convert($path, $outfile, $w, $h, $style) {
  $command = null;

  $lock = fopen("$outfile.lock", 'c');
  flock($lock, LOCK_EX);

  # another request could have converted the photo while we were waiting for the lock
  if (!file_exists($outfile)) {
    # writing to a temporary file and renaming it is atomic, so readers never see a partial video
    $partfile = "$outfile.".getmypid().".part";
    $command = video_command($path, $partfile, $w, $h, $style);
    exec($command, $output, $return);

    if ($return == 0 && @filesize($partfile) > 0) rename($partfile, $outfile);
    else @unlink($partfile);
  }

  # removing the lock file while still holding the lock avoids piling them up in the temp directory
  @unlink("$outfile.lock");
  flock($lock, LOCK_UN);
  fclose($lock);

  return $command;
}

# Opens the converted video for streaming, converting it again if a parallel request has just removed it
function open_video($path, $outfile, $w, $h, $style, &$command) {
  for ($attempt = 0; $attempt < 3; $attempt++) {
    $video = @fopen($outfile, 'rb');
    if ($video) return $video;
    $command = convert($path, $outfile, $w, $h, $style) ?: $command;
  }
  return false;
}

$command = file_exists($outfile) ? null : convert($path, $outfile, $w, $h, $style);

header('Last-Modified: '.gmdate('D, d M Y H:i:s', filemtime($path)).' GMT');
header('Accept-Ranges: none');

if ($preload) {
  $size = @filesize($outfile);
  echo $size."\n";
  if (!$size && $command) echo $command;
}
else {
  $video = open_video($path, $outfile, $w, $h, $style, $command);
  if (!$video) {
    header("HTTP/1.0 500 Internal Server Error");
    echo "Conversion failed: $command";
    exit;
  }

  header("Content-type: video/mp4");
  header("Content-disposition: inline; filename=" . basename($outfile));
  header('Content-Length: ' . fstat($video)['size']);

  if (ob_get_level()) ob_clean();
  flush();
  fpassthru($video);
  fclose($video);
  @unlink($outfile);
}
