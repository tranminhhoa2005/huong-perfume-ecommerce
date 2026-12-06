<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use PDO;

/** Bộ điều khiển danh sách, chi tiết và các thao tác AJAX của sản phẩm. */
final class ProductController extends Controller
{
    public function index(): string
    {
        $pdo = Database::connection();
        $filters = [
            'brand' => array_values(array_filter(array_map('intval', (array)($_GET['brand'] ?? [])))),
            'gender' => array_values(array_intersect((array)($_GET['gender'] ?? []), ['men','women','unisex'])),
            'note_group' => array_values(array_filter(array_map('strval', (array)($_GET['note_group'] ?? [])))),
            'concentration' => array_values(array_intersect((array)($_GET['concentration'] ?? []), ['parfum','edp','edt','edc','cologne','mist'])),
            'volume' => array_values(array_filter(array_map('floatval', (array)($_GET['volume'] ?? [])), static fn($v) => $v > 0 && $v <= 1000)),
            'price_min' => max(0, (float)($_GET['price_min'] ?? 0)),
            'price_max' => max(0, (float)($_GET['price_max'] ?? 0)),
            'origin' => trim((string)($_GET['origin'] ?? '')),
            'sort' => (string)($_GET['sort'] ?? 'newest'),
        ];
        if ($filters['price_max'] > 0 && $filters['price_max'] < $filters['price_min']) {
            [$filters['price_min'], $filters['price_max']] = [$filters['price_max'], $filters['price_min']];
        }
        $where = ["p.status = 'active'", "EXISTS (SELECT 1 FROM product_variants av WHERE av.product_id=p.id AND av.status='active')"];
        $params = [];
        $searchTerm=trim((string)($_GET['q']??''));
        if (mb_strlen($searchTerm)>=2) { $where[]='(p.name LIKE :search_name OR b.name LIKE :search_brand)'; $params[':search_name']='%'.$searchTerm.'%'; $params[':search_brand']='%'.$searchTerm.'%'; }
        $in = static function (string $column, array $values, string $key) use (&$where, &$params): void {
            if (!$values) return;
            $holders=[]; foreach ($values as $i=>$value) { $name=':'.$key.$i; $holders[]=$name; $params[$name]=$value; }
            $where[]=$column.' IN ('.implode(',', $holders).')';
        };
        $in('p.brand_id', $filters['brand'], 'brand');
        $in('p.gender', $filters['gender'], 'gender');
        $in('p.concentration', $filters['concentration'], 'conc');
        $in('pv.size_ml', $filters['volume'], 'vol');
        if ($filters['note_group']) {
            $noteParts=[];
            foreach ($filters['note_group'] as $i=>$group) {
                if (!in_array($group, ['top','heart','base'], true)) continue;
                $key='ng'.$i; $noteParts[]="EXISTS (SELECT 1 FROM product_notes pn WHERE pn.product_id=p.id AND pn.note_stage=:{$key})"; $params[':'.$key]=$group;
            }
            if ($noteParts) $where[]='('.implode(' OR ', $noteParts).')';
        }
        if ($filters['price_min'] > 0) { $where[]='pv.price >= :price_min'; $params[':price_min']=$filters['price_min']; }
        if ($filters['price_max'] > 0) { $where[]='pv.price <= :price_max'; $params[':price_max']=$filters['price_max']; }
        if ($filters['origin'] !== '') { $where[]='p.origin LIKE :origin'; $params[':origin']='%'.$filters['origin'].'%'; }
        $sorts = [
            'newest' => 'p.created_at DESC, p.id DESC',
            'price_asc' => 'MIN(pv.price) ASC',
            'price_desc' => 'MIN(pv.price) DESC',
            'bestseller' => 'COALESCE(ps.sold_count,0) DESC, p.created_at DESC',
            'rating' => 'COALESCE(AVG(rv.rating),0) DESC, p.created_at DESC',
        ];
        $sort = $sorts[$filters['sort']] ?? $sorts['newest'];
        $joins = " FROM products p JOIN brands b ON b.id=p.brand_id JOIN product_variants pv ON pv.product_id=p.id AND pv.status='active' LEFT JOIN reviews rv ON rv.product_id=p.id AND rv.status='approved' LEFT JOIN product_stats ps ON ps.product_id=p.id ";
        $group = ' GROUP BY p.id,b.name ';
        $whereSql=' WHERE '.implode(' AND ', $where);
        $countStmt=$pdo->prepare('SELECT COUNT(DISTINCT p.id)'.$joins.$whereSql); $countStmt->execute($params); $total=(int)$countStmt->fetchColumn();
        $perPage=12; $lastPage=max(1,(int)ceil($total/$perPage)); $page=min($lastPage,max(1,(int)($_GET['page']??1))); $offset=($page-1)*$perPage;
        $sql="SELECT p.*, b.name AS brand_name, MIN(pv.price) AS price, MAX(pv.compare_price) AS sale_price, MIN(pi.image_path) AS image, (SELECT pi2.image_path FROM product_images pi2 WHERE pi2.product_id=p.id AND pi2.is_primary=0 ORDER BY pi2.sort_order,pi2.id LIMIT 1) AS hover_image, COALESCE(AVG(rv.rating),0) AS average_rating, COUNT(DISTINCT rv.id) AS review_count {$joins} LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 {$whereSql}{$group} ORDER BY {$sort} LIMIT :limit OFFSET :offset";
        $stmt=$pdo->prepare($sql);
        foreach ($params as $key=>$value) $stmt->bindValue($key,$value,is_int($value)||is_float($value)?PDO::PARAM_STR:PDO::PARAM_STR);
        $stmt->bindValue(':limit',$perPage,PDO::PARAM_INT); $stmt->bindValue(':offset',$offset,PDO::PARAM_INT); $stmt->execute();
        $products=$stmt->fetchAll();
        $brands=$pdo->query("SELECT id,name,slug FROM brands WHERE status='active' ORDER BY name")->fetchAll();
        $categories=$pdo->query("SELECT id,name,slug FROM categories WHERE status='active' ORDER BY sort_order,name")->fetchAll();
        $volumes=$pdo->query("SELECT DISTINCT size_ml FROM product_variants WHERE status='active' ORDER BY size_ml")->fetchAll(PDO::FETCH_COLUMN);
        $origins=$pdo->query("SELECT DISTINCT origin FROM products WHERE status='active' AND origin IS NOT NULL AND origin<>'' ORDER BY origin")->fetchAll(PDO::FETCH_COLUMN);
        $query=$_GET; unset($query['page']);
        return $this->render('products/index',[
            'title'=>'Nước hoa chính hãng | Hương','metaDescription'=>'Khám phá bộ sưu tập nước hoa theo thương hiệu, nhóm hương, dung tích và mức giá.',
            'products'=>$products,'brands'=>$brands,'categories'=>$categories,'volumes'=>$volumes,'origins'=>$origins,
            'filters'=>$filters,'pageData'=>['page'=>$page,'last_page'=>$lastPage,'total'=>$total,'per_page'=>$perPage],
            'queryString'=>http_build_query($query),'canonical'=>url('san-pham'),
        ]);
    }

    /** Endpoint JSON cho autocomplete, giới hạn kết quả và chỉ trả sản phẩm đang bán. */
    public function search(): string
    {
        $term=trim((string)($_GET['q']??''));
        if (mb_strlen($term)<2) return $this->json(['items'=>[]]);
        $stmt=Database::statement("SELECT p.name,p.slug,COALESCE(pi.image_path,'assets/img/perfume-placeholder.svg') AS thumbnail,MIN(v.price) AS price FROM products p LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 JOIN product_variants v ON v.product_id=p.id AND v.status='active' WHERE p.status='active' AND p.name LIKE :term GROUP BY p.id,p.name,p.slug,pi.image_path ORDER BY p.created_at DESC LIMIT 8",[':term'=>'%'.$term.'%']);
        return $this->json(['items'=>array_map(static fn($r)=>['name'=>$r['name'],'slug'=>$r['slug'],'thumbnail'=>url($r['thumbnail']),'price'=>(float)$r['price'],'price_formatted'=>money_format_vnd($r['price'])],$stmt->fetchAll())]);
    }

    public function show(string $slug): string
    {
        $pdo=Database::connection();
        $stmt=$pdo->prepare("SELECT p.*,b.name AS brand_name,b.slug AS brand_slug,c.name AS category_name,COALESCE(AVG(r.rating),0) AS average_rating,COUNT(DISTINCT r.id) AS review_count FROM products p JOIN brands b ON b.id=p.brand_id JOIN categories c ON c.id=p.category_id LEFT JOIN reviews r ON r.product_id=p.id AND r.status='approved' WHERE p.slug=:slug AND p.status='active' GROUP BY p.id,b.name,b.slug,c.name LIMIT 1");
        $stmt->execute([':slug'=>$slug]); $product=$stmt->fetch();
        if (!$product) { http_response_code(404); return $this->render('errors/404',['title'=>'Không tìm thấy sản phẩm']); }
        $stmt=$pdo->prepare("SELECT * FROM product_variants WHERE product_id=:id AND status='active' ORDER BY size_ml"); $stmt->execute([':id'=>$product['id']]); $variants=$stmt->fetchAll();
        $stmt=$pdo->prepare("SELECT * FROM product_images WHERE product_id=:id ORDER BY is_primary DESC,sort_order,id"); $stmt->execute([':id'=>$product['id']]); $images=$stmt->fetchAll();
        $notes=[]; foreach (['top'=>'top_notes','heart'=>'heart_notes','base'=>'base_notes'] as $stage=>$field) {
            $ns=$pdo->prepare("SELECT fn.name FROM product_notes pn JOIN fragrance_notes fn ON fn.id=pn.note_id WHERE pn.product_id=:id AND pn.note_stage=:stage ORDER BY fn.name"); $ns->execute([':id'=>$product['id'],':stage'=>$stage]);
            $names=$ns->fetchAll(PDO::FETCH_COLUMN); $notes[$stage]=$names ?: array_values(array_filter(array_map('trim',preg_split('/[,，、]/u',(string)($product[$field]??'')) ?: [])));
        }
        $rs=$pdo->prepare("SELECT r.id,r.rating,r.title,r.content,r.admin_reply,r.created_at,u.name AS user_name FROM reviews r LEFT JOIN users u ON u.id=r.user_id WHERE r.product_id=:id AND r.status='approved' ORDER BY r.created_at DESC LIMIT 10"); $rs->execute([':id'=>$product['id']]); $reviews=$rs->fetchAll();
        foreach ($reviews as &$review) { $ri=$pdo->prepare('SELECT image_path FROM review_images WHERE review_id=? ORDER BY sort_order,id'); $ri->execute([(int)$review['id']]); $review['images']=$ri->fetchAll(PDO::FETCH_COLUMN); } unset($review);
        $canReview=false; $reviewOrderCode='';
        if (!empty($_SESSION['user']['id'])) {
            $elig=$pdo->prepare("SELECT o.id,o.order_code FROM orders o JOIN order_items oi ON oi.order_id=o.id JOIN product_variants v ON v.id=oi.variant_id WHERE o.user_id=? AND o.status='completed' AND v.product_id=? AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.user_id=o.user_id AND r.order_id=o.id AND r.product_id=v.product_id) ORDER BY o.updated_at DESC LIMIT 1");
            $elig->execute([(int)$_SESSION['user']['id'],(int)$product['id']]); $eligibleReview=$elig->fetch();
            if ($eligibleReview) { $canReview=true; $reviewOrderCode=(string)$eligibleReview['order_code']; }
        }
        $relatedStmt=$pdo->prepare("SELECT DISTINCT p.id,p.name,p.slug,b.name AS brand_name,MIN(v.price) AS price,MAX(v.compare_price) AS sale_price,MIN(pi.image_path) AS image,p.created_at,(SELECT COALESCE(AVG(rx.rating),0) FROM reviews rx WHERE rx.product_id=p.id AND rx.status='approved') AS average_rating,(SELECT COUNT(*) FROM reviews rc WHERE rc.product_id=p.id AND rc.status='approved') AS review_count FROM products p JOIN brands b ON b.id=p.brand_id JOIN product_variants v ON v.product_id=p.id AND v.status='active' LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 WHERE p.status='active' AND p.id<>:id AND (p.brand_id=:brand OR p.category_id=:category OR EXISTS (SELECT 1 FROM product_notes pn JOIN product_notes source ON source.note_id=pn.note_id WHERE source.product_id=:source_id AND pn.product_id=p.id)) GROUP BY p.id,p.name,p.slug,b.name,p.created_at ORDER BY p.created_at DESC LIMIT 4"); $relatedStmt->execute([':id'=>$product['id'],':brand'=>$product['brand_id'],':category'=>$product['category_id'],':source_id'=>$product['id']]); $related=$relatedStmt->fetchAll();
        $recent=$_SESSION['recent_products']??[]; $recent=array_values(array_unique(array_filter(array_map('intval',$recent),static fn($id)=>$id!==(int)$product['id']))); $recent=array_slice($recent,0,8);
        $recentProducts=[]; if ($recent) { $marks=implode(',',array_fill(0,count($recent),'?')); $q=$pdo->prepare("SELECT p.id,p.name,p.slug,b.name AS brand_name,MIN(v.price) AS price,MAX(v.compare_price) AS sale_price,MIN(pi.image_path) AS image,p.created_at,(SELECT COALESCE(AVG(rx.rating),0) FROM reviews rx WHERE rx.product_id=p.id AND rx.status='approved') AS average_rating,(SELECT COUNT(*) FROM reviews rc WHERE rc.product_id=p.id AND rc.status='approved') AS review_count FROM products p JOIN brands b ON b.id=p.brand_id JOIN product_variants v ON v.product_id=p.id AND v.status='active' LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 WHERE p.id IN ({$marks}) AND p.status='active' GROUP BY p.id,p.name,p.slug,b.name,p.created_at"); $q->execute($recent); $recentProducts=$q->fetchAll(); }
        array_unshift($recent,(int)$product['id']); $_SESSION['recent_products']=array_slice(array_values(array_unique($recent)),0,8);
        $primaryImage=$images[0]['image_path']??'assets/img/perfume-placeholder.svg';
        $description=trim((string)($product['meta_description']??'')) ?: mb_substr(trim(strip_tags((string)$product['description'])),0,155);
        $canonical=url('san-pham/'.$product['slug']);
        $minPrice=$variants?(float)min(array_column($variants,'price')):0; $maxPrice=$variants?(float)max(array_column($variants,'price')):0;
        return $this->render('products/show',[
            'title'=>($product['meta_title']?:$product['name'].' | Hương'),'metaDescription'=>$description,'canonical'=>$canonical,
            'product'=>$product,'variants'=>$variants,'images'=>$images,'primaryImage'=>$primaryImage,'notes'=>$notes,'reviews'=>$reviews,'canReview'=>$canReview,'reviewOrderCode'=>$reviewOrderCode,'related'=>$related,'recentProducts'=>$recentProducts,
            'minPrice'=>$minPrice,'schemaProduct'=>['@context'=>'https://schema.org','@type'=>'Product','name'=>$product['name'],'description'=>$description,'image'=>array_map(static fn($im)=>url($im['image_path']),$images?:[['image_path'=>$primaryImage]]),'sku'=>$product['sku'],'brand'=>['@type'=>'Brand','name'=>$product['brand_name']],'aggregateRating'=>(int)$product['review_count']>0?['@type'=>'AggregateRating','ratingValue'=>(float)$product['average_rating'],'reviewCount'=>(int)$product['review_count']]:null,'offers'=>['@type'=>'AggregateOffer','priceCurrency'=>'VND','lowPrice'=>$minPrice,'highPrice'=>$maxPrice,'offerCount'=>count($variants),'availability'=>array_sum(array_column($variants,'stock_quantity'))>0?'https://schema.org/InStock':'https://schema.org/OutOfStock','url'=>$canonical]],
        ]);
    }

    /** Trả giá và tồn kho theo biến thể; luôn kiểm tra biến thể thuộc sản phẩm. */
    public function variant(): string
    {
        $productId=(int)($_GET['product_id']??0); $variantId=(int)($_GET['variant_id']??0);
        $stmt=Database::statement("SELECT id,size_ml,price,compare_price,stock_quantity FROM product_variants WHERE id=:variant AND product_id=:product AND status='active' LIMIT 1",[':variant'=>$variantId,':product'=>$productId]);
        $variant=$stmt->fetch(); if (!$variant) return $this->json(['error'=>'Biến thể không hợp lệ.'],404);
        return $this->json(['variant'=>$variant,'price_formatted'=>money_format_vnd($variant['price']),'compare_price_formatted'=>$variant['compare_price']?money_format_vnd($variant['compare_price']):null,'in_stock'=>(int)$variant['stock_quantity']>0]);
    }

    public function addCart(): string
    {
        if (!$this->verifyCsrf()) return $this->json(['error'=>'Phiên làm việc hết hạn. Tải lại trang và thử lại.'],419);
        $variantId=(int)($_POST['variant_id']??0); $productId=(int)($_POST['product_id']??0); $quantity=max(1,min(10,(int)($_POST['quantity']??1)));
        if ($variantId<1 && $productId>0) { $pick=Database::statement("SELECT id FROM product_variants WHERE product_id=:product AND status='active' ORDER BY size_ml ASC LIMIT 1",[':product'=>$productId])->fetchColumn(); $variantId=(int)$pick; }
        $stmt=Database::statement("SELECT v.id,v.product_id,v.stock_quantity,p.name FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=:id AND v.status='active' AND p.status='active'",[':id'=>$variantId]); $variant=$stmt->fetch();
        if (!$variant || (int)$variant['stock_quantity']<$quantity) return $this->json(['error'=>'Sản phẩm không đủ tồn kho.'],422);
        // Giỏ phiên được giữ trong session ở giai đoạn này; giai đoạn giỏ hàng sẽ đồng bộ vào bảng carts.
        if (!isset($_SESSION['cart'])||!is_array($_SESSION['cart'])) $_SESSION['cart']=[];
        $current=(int)($_SESSION['cart'][$variantId]??0); $_SESSION['cart'][$variantId]=min((int)$variant['stock_quantity'],$current+$quantity);
        return $this->json(['message'=>'Đã thêm vào giỏ hàng.','cart_count'=>array_sum($_SESSION['cart']),'product'=>['id'=>(int)$variant['product_id'],'name'=>$variant['name']]]);
    }

    public function wishlist(): string
    {
        if (!$this->verifyCsrf()) return $this->json(['error'=>'CSRF token không hợp lệ.'],419);
        if (empty($_SESSION['user']['id'])) return $this->json(['error'=>'Vui lòng đăng nhập để dùng danh sách yêu thích.','login_url'=>url('dang-nhap')],401);
        $productId=(int)($_POST['product_id']??0); $userId=(int)$_SESSION['user']['id'];
        $exists=Database::statement('SELECT id FROM wishlists WHERE user_id=:user AND product_id=:product',[':user'=>$userId,':product'=>$productId])->fetchColumn();
        if ($exists) { Database::statement('DELETE FROM wishlists WHERE user_id=:user AND product_id=:product',[':user'=>$userId,':product'=>$productId]); return $this->json(['active'=>false,'message'=>'Đã xóa khỏi yêu thích.']); }
        Database::statement('INSERT INTO wishlists(user_id,product_id) SELECT :user,id FROM products WHERE id=:product AND status=\'active\'',[':user'=>$userId,':product'=>$productId]);
        return $this->json(['active'=>true,'message'=>'Đã thêm vào yêu thích.']);
    }

    /** Trang danh sách tất cả thương hiệu (/thuong-hieu). */
    public function brands(): string
    {
        $brands = [];
        try {
            $brands = Database::connection()->query(
                "SELECT b.id,b.name,b.slug,b.logo,b.country,b.description,COUNT(p.id) AS product_count
                 FROM brands b LEFT JOIN products p ON p.brand_id=b.id AND p.status='active'
                 WHERE b.status='active' GROUP BY b.id,b.name,b.slug,b.logo,b.country,b.description ORDER BY b.name"
            )->fetchAll();
        } catch (\Throwable $e) { /* hiển thị trang trống nếu database lỗi */ }
        return $this->render('products/brands', [
            'title' => 'Thương hiệu nước hoa | Hương',
            'metaDescription' => 'Khám phá các thương hiệu nước hoa được tuyển chọn tại Hương: Chanel, Dior, Yves Saint Laurent, Jo Malone London, Maison Margiela.',
            'brands' => $brands,
        ]);
    }

    /** /thuong-hieu/{slug}: trang giới thiệu thương hiệu kèm sản phẩm. */
    public function brand(string $slug): string
    {
        $brand = null; $products = []; $others = []; $productCount = 0;
        try {
            $db = Database::connection();
            $stmt = $db->prepare("SELECT id,name,slug,logo,country,description FROM brands WHERE slug=:slug AND status='active' LIMIT 1");
            $stmt->execute([':slug' => $slug]);
            $brand = $stmt->fetch() ?: null;
            if ($brand) {
                $sql = "SELECT p.*,b.name AS brand_name,(SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC,pi.sort_order LIMIT 1) AS image,(SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.id AND pi.is_primary=0 ORDER BY pi.sort_order LIMIT 1) AS hover_image,(SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id=p.id AND pv.status='active') AS price,(SELECT MIN(pv.compare_price) FROM product_variants pv WHERE pv.product_id=p.id AND pv.status='active' AND pv.compare_price>pv.price) AS sale_price,(SELECT COALESCE(AVG(r.rating),0) FROM reviews r WHERE r.product_id=p.id AND r.status='approved') AS average_rating,(SELECT COUNT(*) FROM reviews r WHERE r.product_id=p.id AND r.status='approved') AS review_count FROM products p JOIN brands b ON b.id=p.brand_id WHERE p.status='active' AND p.brand_id=:bid ORDER BY p.created_at DESC,p.id DESC LIMIT 12";
                $q = $db->prepare($sql); $q->execute([':bid' => (int)$brand['id']]); $products = $q->fetchAll();
                $c = $db->prepare("SELECT COUNT(*) FROM products WHERE status='active' AND brand_id=:bid"); $c->execute([':bid' => (int)$brand['id']]); $productCount = (int)$c->fetchColumn();
                $o = $db->prepare("SELECT id,name,slug,logo FROM brands WHERE status='active' AND id<>:bid ORDER BY name LIMIT 5"); $o->execute([':bid' => (int)$brand['id']]); $others = $o->fetchAll();
            }
        } catch (\Throwable $e) { $brand = null; }
        if (!$brand) {
            http_response_code(404);
            return $this->render('errors/404', ['title' => 'Không tìm thấy thương hiệu']);
        }
        return $this->render('products/brand', [
            'title' => $brand['name'] . ' | Thương hiệu | Hương',
            'metaDescription' => mb_substr((string)($brand['description'] ?: 'Nước hoa ' . $brand['name'] . ' chính hãng tại Hương.'), 0, 155),
            'brand' => $brand, 'products' => $products, 'others' => $others, 'productCount' => $productCount,
        ]);
    }
}
