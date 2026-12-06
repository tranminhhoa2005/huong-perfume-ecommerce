<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller;

/** Minimal, privacy-conscious A/B event logger. Disabled unless AB_TEST_ENABLED=1. */
final class ConversionController extends Controller
{
    public function track(): string
    {
        if ((getenv('AB_TEST_ENABLED') ?: '0') !== '1') return $this->json(['ok'=>false,'error'=>'A/B test is disabled.'],404);
        if (!$this->verifyCsrf()) return $this->json(['ok'=>false,'error'=>'Invalid CSRF token.'],419);
        $event=(string)($_POST['event']??'');
        $allowed=['variant_assigned','view_product','add_to_cart','begin_checkout','purchase'];
        if (!in_array($event,$allowed,true)) return $this->json(['ok'=>false,'error'=>'Invalid event.'],422);
        $variant=(string)($_POST['variant']??'A');
        if (!in_array($variant,['A','B'],true)) $variant='A';
        $path=(string)($_POST['path']??'/');
        $path='/'.ltrim(parse_url($path,PHP_URL_PATH) ?: '/', '/');
        $path=substr(preg_replace('/[^\pL\pN\/_-]/u','',$path) ?: '/',0,180);
        $record=['time'=>gmdate('c'),'event'=>$event,'variant'=>$variant,'path'=>$path,'session'=>substr(hash('sha256',session_id()),0,16)];
        $root=dirname(__DIR__,2); $dir=$root.'/storage/logs';
        if (!is_dir($dir) && !@mkdir($dir,0750,true) && !is_dir($dir)) return $this->json(['ok'=>false],500);
        $line=json_encode($record,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
        if ($line===false || @file_put_contents($dir.'/conversion.log',$line.PHP_EOL,FILE_APPEND|LOCK_EX)===false) return $this->json(['ok'=>false],500);
        return $this->json(['ok'=>true]);
    }
}
