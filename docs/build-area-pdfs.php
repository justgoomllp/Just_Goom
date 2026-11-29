<?php

/**
 * Convert Admin / Customer / Agent Markdown guides to PDF (Chrome headless).
 * Run: php docs/build-area-pdfs.php
 */

declare(strict_types=1);

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

require __DIR__.'/../vendor/autoload.php';

$docsDir = __DIR__;
$imagesDir = $docsDir.DIRECTORY_SEPARATOR.'images';
$outDir = $docsDir.DIRECTORY_SEPARATOR.'pdf';
$htmlDir = $outDir.DIRECTORY_SEPARATOR.'html';

foreach ([$outDir, $htmlDir] as $dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

$chromeCandidates = [
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    getenv('LOCALAPPDATA').'\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
    'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
];

$chrome = null;
foreach ($chromeCandidates as $candidate) {
    if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
        $chrome = $candidate;
        break;
    }
}

if ($chrome === null) {
    fwrite(STDERR, "Chrome/Edge not found. Cannot print PDF.\n");
    exit(1);
}

$guides = [
    'admin-area.md' => ['Just-Goom-Admin-Area-Guide.pdf', 'Admin Area — Step-by-Step Guide'],
    'customer-area.md' => ['Just-Goom-Customer-Area-Guide.pdf', 'Customer Area — Step-by-Step Guide'],
    'agent-area.md' => ['Just-Goom-Agent-Area-Guide.pdf', 'Agent Area — Step-by-Step Guide'],
];

$environment = new Environment([
    'html_input' => 'strip',
    'allow_unsafe_links' => false,
]);
$environment->addExtension(new CommonMarkCoreExtension());
$environment->addExtension(new TableExtension());
$converter = new MarkdownConverter($environment);

$imageCache = [];

$toDataUri = static function (string $path) use (&$imageCache): ?string {
    $real = realpath($path);
    if ($real === false || ! is_file($real)) {
        return null;
    }
    if (isset($imageCache[$real])) {
        return $imageCache[$real];
    }

    $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
    $mime = match ($ext) {
        'jpg', 'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        default => 'image/png',
    };

    $imageCache[$real] = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($real));

    return $imageCache[$real];
};

foreach ($guides as $mdFile => [$pdfFile, $title]) {
    echo "Building {$pdfFile}...\n";

    $mdPath = $docsDir.DIRECTORY_SEPARATOR.$mdFile;
    if (! is_file($mdPath)) {
        fwrite(STDERR, "Missing: {$mdFile}\n");
        continue;
    }

    $markdown = (string) file_get_contents($mdPath);
    $markdown = preg_replace(
        '/```mermaid\s*[\s\S]*?```/u',
        "*[Flow diagram omitted in PDF — see the Markdown guide.]*\n",
        $markdown
    ) ?? $markdown;

    $htmlBody = $converter->convert($markdown)->getContent();

    $htmlBody = preg_replace_callback(
        '/<img\s+([^>]*?)src="([^"]+)"([^>]*)>/i',
        static function (array $m) use ($docsDir, $imagesDir, $toDataUri): string {
            $src = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5);
            if (preg_match('#^(https?:|data:)#i', $src)) {
                return $m[0];
            }

            $path = str_starts_with($src, 'images/')
                ? $imagesDir.DIRECTORY_SEPARATOR.basename($src)
                : $docsDir.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $src);

            $dataUri = $toDataUri($path);
            if ($dataUri === null) {
                return '<p><em>[Screenshot missing: '.htmlspecialchars(basename($src), ENT_QUOTES).']</em></p>';
            }

            $alt = '';
            if (preg_match('/alt="([^"]*)"/i', $m[1].$m[3], $altMatch)) {
                $alt = $altMatch[1];
            }

            return '<div class="shot"><img src="'.$dataUri.'" alt="'.htmlspecialchars($alt, ENT_QUOTES).'"></div>';
        },
        $htmlBody
    ) ?? $htmlBody;

    $generatedAt = date('d M Y H:i');
    $safeTitle = htmlspecialchars($title, ENT_QUOTES);

    $fullHtml = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{$safeTitle}</title>
<style>
  @page { margin: 16mm 14mm; size: A4; }
  body { font-family: "Segoe UI", Arial, sans-serif; font-size: 12px; line-height: 1.5; color: #1a2b3c; max-width: 820px; margin: 0 auto; }
  h1 { font-size: 22px; color: #0d3b66; margin: 0 0 10px; border-bottom: 2px solid #0d3b66; padding-bottom: 8px; }
  h2 { font-size: 16px; color: #0d3b66; margin: 22px 0 8px; page-break-after: avoid; }
  h3 { font-size: 13px; color: #1e4b7b; margin: 14px 0 6px; }
  p, li { margin: 5px 0; }
  ul, ol { padding-left: 20px; margin: 6px 0; }
  table { width: 100%; border-collapse: collapse; margin: 10px 0 14px; font-size: 11px; }
  th, td { border: 1px solid #c5d0db; padding: 6px 8px; text-align: left; vertical-align: top; }
  th { background: #0d3b66; color: #fff; }
  tr:nth-child(even) td { background: #f4f7fa; }
  blockquote { margin: 10px 0; padding: 10px 12px; background: #fff8e6; border-left: 4px solid #e6a817; color: #5a4a1a; }
  code { font-size: 11px; background: #eef2f6; padding: 1px 4px; border-radius: 3px; }
  pre { background: #eef2f6; padding: 10px; font-size: 10px; white-space: pre-wrap; }
  a { color: #0d3b66; text-decoration: none; }
  hr { border: none; border-top: 1px solid #d0d7de; margin: 16px 0; }
  .shot { margin: 12px 0 16px; text-align: center; page-break-inside: avoid; }
  .shot img { max-width: 100%; max-height: 360px; border: 1px solid #d0d7de; border-radius: 4px; }
  .footer-note { margin-top: 24px; font-size: 10px; color: #667788; border-top: 1px solid #d0d7de; padding-top: 10px; }
</style>
</head>
<body>
{$htmlBody}
<p class="footer-note">Just Goom LLP — Generated {$generatedAt} · https://latest.justgoom.com/</p>
</body>
</html>
HTML;

    $htmlName = pathinfo($pdfFile, PATHINFO_FILENAME).'.html';
    $htmlPath = $htmlDir.DIRECTORY_SEPARATOR.$htmlName;
    $pdfPath = $outDir.DIRECTORY_SEPARATOR.$pdfFile;
    file_put_contents($htmlPath, $fullHtml);

    $htmlUrl = 'file:///'.str_replace('\\', '/', $htmlPath);
    $cmd = [
        $chrome,
        '--headless=new',
        '--disable-gpu',
        '--no-pdf-header-footer',
        '--print-to-pdf='.$pdfPath,
        $htmlUrl,
    ];

    $descriptor = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open($cmd, $descriptor, $pipes, null, null, ['bypass_shell' => true]);
    if (! is_resource($process)) {
        fwrite(STDERR, "Failed to start Chrome for {$pdfFile}\n");
        continue;
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);

    if (! is_file($pdfPath) || filesize($pdfPath) < 1000) {
        fwrite(STDERR, "PDF failed for {$pdfFile} (exit {$code})\n{$stderr}\n{$stdout}\n");
        continue;
    }

    echo 'Created: docs/pdf/'.$pdfFile.' ('.number_format(filesize($pdfPath) / 1024, 1)." KB)\n";
}

echo "Done.\n";
