<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;
use App\Core\FileCache;
use Throwable;
class HomeController extends Controller {
 public function index(): string {
  $data=['title'=>'Hương | Mỗi mùi hương, một câu chuyện','banners'=>[],'categories'=>[],'newProducts'=>[],'bestSellers'=>[],'promotions'=>[],'brands'=>[],'posts'=>[]];
  try { $db=Database::connection();
   $data['banners']=FileCache::remember('home.banners.v1',3600,static fn()=>$db->query("SELECT id,title,subtitle,image_path,link_url,position,sort_order FROM banners WHERE status='active' AND position='home' AND (starts_at IS NULL OR starts_at<=NOW()) AND (ends_at IS NULL OR ends_at>=NOW()) ORDER BY sort_order,id DESC LIMIT 10")->fetchAll());
   $data['categories']=FileCache::remember('catalog.categories.v1',3600,static fn()=>$db->query("SELECT id,parent_id,name,slug,image,sort_order FROM categories WHERE status='active' ORDER BY sort_order,id LIMIT 8")->fetchAll());
   $base="SELECT p.*,b.name AS brand_name,(SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC,pi.sort_order LIMIT 1) AS image,(SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.id AND pi.is_primary=0 ORDER BY pi.sort_order LIMIT 1) AS hover_image,(SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id=p.id AND pv.status='active') AS price,(SELECT MIN(pv.compare_price) FROM product_variants pv WHERE pv.product_id=p.id AND pv.status='active' AND pv.compare_price>pv.price) AS sale_price,(SELECT COALESCE(AVG(r.rating),0) FROM reviews r WHERE r.product_id=p.id AND r.status='approved') AS average_rating,(SELECT COUNT(*) FROM reviews r WHERE r.product_id=p.id AND r.status='approved') AS review_count FROM products p JOIN brands b ON b.id=p.brand_id WHERE p.status='active'";
   $data['newProducts']=$db->query($base.' ORDER BY p.created_at DESC LIMIT 10')->fetchAll();
   $bestBase=str_replace('SELECT p.*,b.name AS brand_name,', "SELECT p.*,b.name AS brand_name,(SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN product_variants pv ON pv.id=oi.variant_id WHERE pv.product_id=p.id AND o.status IN ('confirmed','processing','shipping','completed')) AS sold_count,", $base);
   $data['bestSellers']=$db->query($bestBase.' ORDER BY sold_count DESC,p.created_at DESC LIMIT 10')->fetchAll();
   $data['promotions']=$db->query($base." AND EXISTS(SELECT 1 FROM product_variants pv WHERE pv.product_id=p.id AND pv.status='active' AND pv.compare_price>pv.price) ORDER BY p.updated_at DESC LIMIT 10")->fetchAll();
   $data['brands']=FileCache::remember('catalog.brands.v1',3600,static fn()=>$db->query("SELECT id,name,slug,logo,country FROM brands WHERE status='active' ORDER BY name LIMIT 10")->fetchAll());
   $data['posts']=$db->query("SELECT * FROM posts WHERE status='published' AND (published_at IS NULL OR published_at<=NOW()) ORDER BY published_at DESC,created_at DESC LIMIT 3")->fetchAll();
   $data['socialProofSold']=(int)$db->query("SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status IN ('confirmed','processing','shipping','completed')")->fetchColumn();
  } catch (Throwable $e) { /* Cho phép xem giao diện ngay cả khi database chưa được import. */ }
  $data['cartCount']=array_sum(array_map('intval',$_SESSION['cart']??[]));
  $data['abTestEnabled']=(getenv('AB_TEST_ENABLED') ?: '0') === '1';
  return $this->render('home/index',$data);
 }
 public function products(): string { return $this->render('home/products',['title'=>'Sản phẩm']); }
 public function product(string $slug): string { return $this->render('home/product',['title'=>'Nước hoa: '.$slug,'slug'=>$slug]); }
 public function dashboard(): string { return $this->render('admin/dashboard',['title'=>'Quản trị Hương']); }
}
