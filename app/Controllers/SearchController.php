<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;
use Throwable;
final class SearchController extends Controller
{
    public function autocomplete(): string
    {
        $q=trim((string)($_GET['q']??''));
        if (mb_strlen($q)<2) return $this->json(['items'=>[]]);
        try {
            $stmt=Database::connection()->prepare("SELECT p.name,p.slug,b.name AS brand_name FROM products p JOIN brands b ON b.id=p.brand_id WHERE p.status='active' AND (p.name LIKE ? OR b.name LIKE ?) ORDER BY p.is_featured DESC,p.name LIMIT 6");
            $term='%'.$q.'%'; $stmt->execute([$term,$term]); $items=[];
            foreach($stmt->fetchAll() as $row) $items[]=['name'=>$row['name'],'brand'=>$row['brand_name'],'url'=>url('san-pham/'.rawurlencode($row['slug']))];
            return $this->json(['items'=>$items]);
        } catch (Throwable) { return $this->json(['items'=>[]]); }
    }
}
