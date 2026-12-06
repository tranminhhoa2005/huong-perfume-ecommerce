<?php
declare(strict_types=1);
namespace App\Core\Middleware;
interface Middleware { public function handle(): bool; }
