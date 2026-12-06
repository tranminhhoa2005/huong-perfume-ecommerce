<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
use App\Services\ImageService;

$service = new ImageService();
$tmp = tempnam(sys_get_temp_dir(), 'fake-image-');
if ($tmp === false) throw new RuntimeException('Không tạo được file test.');
$fakePhp = "<?php echo 'PWNED'; ?>\n";
file_put_contents($tmp, $fakePhp);
$renamedJpg = $tmp . '.jpg'; rename($tmp, $renamedJpg);
try {
    $service->inspectPath($renamedJpg, filesize($renamedJpg));
    fwrite(STDERR, "FAIL: file PHP đổi tên .jpg đã được chấp nhận.\n");
    exit(1);
} catch (RuntimeException $e) {
    echo "PASS: file .php đổi tên .jpg bị chặn: {$e->getMessage()}\n";
} finally { @unlink($renamedJpg); }

$tooLarge = tempnam(sys_get_temp_dir(), 'large-image-');
file_put_contents($tooLarge, str_repeat('A', ImageService::MAX_BYTES + 1));
try { $service->inspectPath($tooLarge, filesize($tooLarge)); fwrite(STDERR, "FAIL: file > 5 MB được chấp nhận.\n"); exit(1); }
catch (RuntimeException $e) { echo "PASS: file vượt 5 MB bị chặn.\n"; }
finally { @unlink($tooLarge); }
