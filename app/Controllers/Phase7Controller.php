<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use PDO;
use Throwable;

final class Phase7Controller extends Controller
{
    private function productSelect(): string
    {
        return "SELECT p.id,p.name,p.slug,p.gender,p.concentration,p.origin,p.description,p.top_notes,p.heart_notes,p.base_notes,p.longevity,p.sillage,p.season,p.occasion, b.name AS brand_name, MIN(v.price) AS price, (SELECT i.image_path FROM product_images i WHERE i.product_id=p.id ORDER BY i.is_primary DESC,i.sort_order,i.id LIMIT 1) AS image FROM products p JOIN brands b ON b.id=p.brand_id JOIN product_variants v ON v.product_id=p.id AND v.status='active' WHERE p.status='active' GROUP BY p.id,b.name";
    }

    public function about(): string { return $this->render('pages/about',['title'=>'Giới thiệu | Hương','metaDescription'=>'Câu chuyện và cam kết của Hương – thế giới nước hoa dành cho bạn.']); }
    public function policy(string $type): string {
        $titles=['doi-tra'=>'Chính sách đổi trả','bao-hanh'=>'Chính sách bảo hành','van-chuyen'=>'Chính sách vận chuyển','bao-mat'=>'Chính sách bảo mật','huong-dan-mua-hang'=>'Hướng dẫn mua hàng'];
        if(!isset($titles[$type])) { http_response_code(404); return $this->render('errors/404',['title'=>'Không tìm thấy trang']); }
        return $this->render('pages/policy',['title'=>$titles[$type].' | Hương','policyTitle'=>$titles[$type],'policyType'=>$type]);
    }
    public function contact(): string { return $this->render('pages/contact',['title'=>'Liên hệ | Hương','metaDescription'=>'Liên hệ với đội ngũ Hương để được hỗ trợ chọn nước hoa và đơn hàng.']); }
    public function contactStore(): never {
        if(!$this->verifyCsrf()){ http_response_code(419); exit('Phiên biểu mẫu hết hạn. Hãy tải lại trang.'); }
        $name=trim((string)($_POST['name']??'')); $email=trim((string)($_POST['email']??'')); $subject=trim((string)($_POST['subject']??'')); $message=trim((string)($_POST['message']??''));
        if(mb_strlen($name)<2||mb_strlen($name)>150||!filter_var($email,FILTER_VALIDATE_EMAIL)||mb_strlen($subject)<3||mb_strlen($subject)>180||mb_strlen($message)<10||mb_strlen($message)>5000){ flash('error','Vui lòng kiểm tra lại thông tin liên hệ.'); redirect('lien-he'); }
        Database::statement('INSERT INTO contact_messages (name,email,subject,message,ip_hash,user_agent) VALUES (:n,:e,:s,:m,:ip,:ua)',[':n'=>$name,':e'=>$email,':s'=>$subject,':m'=>$message,':ip'=>hash('sha256',(string)($_SERVER['REMOTE_ADDR']??'')),':ua'=>mb_substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255)]);
        flash('success','Đã nhận tin nhắn của bạn. Hương sẽ phản hồi sớm nhất có thể.'); redirect('lien-he');
    }
    public function blog(): string {
        $stmt=Database::connection()->query("SELECT id,title,slug,excerpt,cover_image,published_at FROM posts WHERE status='published' AND published_at<=NOW() ORDER BY published_at DESC,id DESC");
        return $this->render('blog/index',['title'=>'Blog mùi hương | Hương','metaDescription'=>'Kiến thức nước hoa, cách chọn mùi hương và bí quyết sử dụng.','posts'=>$stmt->fetchAll()]);
    }
    public function blogShow(string $slug): string {
        $stmt=Database::connection()->prepare("SELECT p.*,u.name AS author_name FROM posts p LEFT JOIN users u ON u.id=p.author_id WHERE p.slug=:slug AND p.status='published' AND p.published_at<=NOW() LIMIT 1"); $stmt->execute([':slug'=>$slug]); $post=$stmt->fetch();
        if(!$post){http_response_code(404);return $this->render('errors/404',['title'=>'Không tìm thấy bài viết']);}
        $related=Database::connection()->prepare("SELECT id,title,slug,excerpt,cover_image,published_at FROM posts WHERE status='published' AND published_at<=NOW() AND id<>:id ORDER BY published_at DESC,id DESC LIMIT 3"); $related->execute([':id'=>(int)$post['id']]); $related=$related->fetchAll();
        return $this->render('blog/show',['title'=>($post['title']?:'Blog').' | Hương','metaDescription'=>$post['excerpt']?:mb_substr(strip_tags((string)$post['content']),0,155),'primaryImage'=>$post['cover_image'],'post'=>$post,'related'=>$related,'structuredData'=>['@context'=>'https://schema.org','@type'=>'Article','headline'=>$post['title'],'description'=>$post['excerpt']??'','datePublished'=>$post['published_at'],'dateModified'=>$post['updated_at'],'author'=>['@type'=>'Person','name'=>$post['author_name']?:'Hương'],'publisher'=>['@type'=>'Organization','name'=>'Hương','url'=>url('')],'mainEntityOfPage'=>url('blog/'.$slug)]]);
    }
    public function quiz(): string { return $this->render('quiz/index',['title'=>'Tìm mùi hương hợp với bạn | Hương','metaDescription'=>'Trả lời vài câu hỏi để khám phá 3 mùi hương phù hợp với phong cách của bạn.']); }
    public function quizResult(): string {
        if(!$this->verifyCsrf()){http_response_code(419);exit('Phiên làm bài hết hạn.');}
        $allowed=['gender'=>['men','women','unisex'],'style'=>['fresh','elegant','sweet','woody','bold'],'season'=>['spring','summer','autumn','winter'],'occasion'=>['daily','office','date','party'],'family'=>['citrus','floral','woody','amber','fresh','aromatic'],'strength'=>['light','balanced','strong']];
        $answers=[]; foreach($allowed as $key=>$values){$v=(string)($_POST[$key]??'');if(!in_array($v,$values,true)){flash('error','Vui lòng trả lời đủ các câu hỏi.');redirect('quiz');}$answers[$key]=$v;}
        $stmt=Database::connection()->query($this->productSelect()); $products=$stmt->fetchAll();
        $familyMap=['citrus'=>['citrus','bergamot','lemon','grapefruit'],'floral'=>['floral','rose','jasmine','iris'],'woody'=>['woody','cedar','sandalwood','vetiver'],'amber'=>['amber','vanilla','tonka','oriental'],'fresh'=>['fresh','aquatic','marine','green'],'aromatic'=>['aromatic','lavender','herbal','spicy']];
        foreach($products as &$p){$hay=mb_strtolower(implode(' ',[$p['top_notes'],$p['heart_notes'],$p['base_notes'],$p['season'],$p['occasion'],$p['description']]),'UTF-8');$score=0;
            if($p['gender']===$answers['gender']||$p['gender']==='unisex'||$answers['gender']==='unisex')$score+=2;
            $styleTerms=['fresh'=>['fresh','citrus','aquatic'],'elegant'=>['iris','rose','woody','amber'],'sweet'=>['vanilla','tonka','sweet','amber'],'woody'=>['woody','cedar','sandalwood','vetiver'],'bold'=>['spicy','leather','oud','amber']];foreach($styleTerms[$answers['style']] as $t)if(str_contains($hay,$t))$score++;
            if(str_contains(mb_strtolower((string)$p['season']),$answers['season']))$score+=2;
            if(str_contains(mb_strtolower((string)$p['occasion']),$answers['occasion']))$score+=2;
            foreach($familyMap[$answers['family']] as $t)if(str_contains($hay,$t)){$score+=3;break;}
            $conc=['light'=>['edt','edc','cologne','mist'],'balanced'=>['edp'],'strong'=>['parfum','extrait']];if(in_array($p['concentration'],$conc[$answers['strength']],true))$score++;
            $p['_score']=$score;
        }unset($p);usort($products,static fn($a,$b)=>$b['_score']<=>$a['_score']);
        $results=array_slice($products,0,3);$_SESSION['quiz_answers']=$answers;
        return $this->render('quiz/results',['title'=>'Kết quả quiz mùi hương | Hương','answers'=>$answers,'products'=>$results]);
    }
    public function compareAdd(string $id): never {
        if(!$this->verifyCsrf()){http_response_code(419);exit('CSRF không hợp lệ');}
        $id=(int)$id; $exists=Database::statement("SELECT id FROM products WHERE id=:id AND status='active'",[':id'=>$id])->fetchColumn();
        if(!$exists){flash('error','Sản phẩm không tồn tại hoặc chưa được bán.');redirect('san-pham');}
        $items=array_values(array_unique(array_map('intval',(array)($_SESSION['compare']??[]))));
        if(!in_array($id,$items,true)){if(count($items)>=3){flash('error','Chỉ có thể so sánh tối đa 3 sản phẩm.');redirect('so-sanh');}$items[]=$id;}
        $_SESSION['compare']=$items; flash('success','Đã thêm sản phẩm vào danh sách so sánh.');redirect('so-sanh');
    }
    public function compareRemove(string $id): never {if(!$this->verifyCsrf()){http_response_code(419);exit('CSRF không hợp lệ');}$_SESSION['compare']=array_values(array_diff(array_map('intval',(array)($_SESSION['compare']??[])),[(int)$id]));redirect('so-sanh');}
    public function compareClear(): never {if(!$this->verifyCsrf()){http_response_code(419);exit('CSRF không hợp lệ');}$_SESSION['compare']=[];redirect('so-sanh');}
    public function compare(): string {
        $ids=array_slice(array_values(array_unique(array_filter(array_map('intval',(array)($_SESSION['compare']??[])),static fn($id)=>$id>0))),0,3);$_SESSION['compare']=$ids;$products=[];
        if($ids){$ph=implode(',',array_fill(0,count($ids),'?'));$sql=preg_replace('/ GROUP BY p\.id,b\.name$/','',$this->productSelect());$stmt=Database::connection()->prepare($sql." AND p.id IN ($ph) GROUP BY p.id,b.name");$stmt->execute($ids);$products=$stmt->fetchAll();}
        return $this->render('compare/index',['title'=>'So sánh nước hoa | Hương','products'=>$products]);
    }
    public function sitemap(): never {
        header('Content-Type: application/xml; charset=utf-8');header('Cache-Control: public, max-age=3600');$base=rtrim(url(''),'/');$urls=[['loc'=>$base.'/','freq'=>'daily'],['loc'=>$base.'/san-pham','freq'=>'daily'],['loc'=>$base.'/gioi-thieu','freq'=>'monthly'],['loc'=>$base.'/chinh-sach/doi-tra','freq'=>'yearly'],['loc'=>$base.'/chinh-sach/bao-hanh','freq'=>'yearly'],['loc'=>$base.'/chinh-sach/van-chuyen','freq'=>'yearly'],['loc'=>$base.'/chinh-sach/bao-mat','freq'=>'yearly'],['loc'=>$base.'/lien-he','freq'=>'monthly'],['loc'=>$base.'/blog','freq'=>'weekly'],['loc'=>$base.'/quiz','freq'=>'monthly'],['loc'=>$base.'/so-sanh','freq'=>'weekly']];
        try{$rows=Database::connection()->query("SELECT slug,updated_at FROM products WHERE status='active'")->fetchAll();foreach($rows as $r)$urls[]=['loc'=>$base.'/san-pham/'.$r['slug'],'lastmod'=>$r['updated_at'],'freq'=>'weekly'];$rows=Database::connection()->query("SELECT slug,updated_at FROM posts WHERE status='published' AND published_at<=NOW()")->fetchAll();foreach($rows as $r)$urls[]=['loc'=>$base.'/blog/'.$r['slug'],'lastmod'=>$r['updated_at'],'freq'=>'monthly'];}catch(Throwable){}
        echo '<?xml version="1.0" encoding="UTF-8"?>'."\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">";foreach($urls as $u){echo '<url><loc>'.htmlspecialchars($u['loc'],ENT_XML1|ENT_QUOTES,'UTF-8').'</loc>';if(!empty($u['lastmod']))echo '<lastmod>'.date('Y-m-d',strtotime($u['lastmod'])).'</lastmod>';echo '<changefreq>'.$u['freq'].'</changefreq></url>'; }echo '</urlset>';exit;
    }
    public function robots(): never {header('Content-Type: text/plain; charset=utf-8');header('Cache-Control: public, max-age=3600');echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /tai-khoan\nDisallow: /thanh-toan\nDisallow: /gio-hang\nSitemap: ".url('sitemap.xml')."\n";exit;}
}
