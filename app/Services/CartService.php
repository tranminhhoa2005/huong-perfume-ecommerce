<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

/**
 * Giỏ hàng thống nhất: khách dùng SESSION, thành viên dùng carts/cart_items.
 * Mọi thao tác đều đọc giá và tồn kho từ database, không tin số liệu từ trình duyệt.
 */
final class CartService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) $_SESSION['cart'] = [];
    }

    public function add(int $variantId, int $quantity = 1): array
    {
        if ($variantId < 1 || $quantity < 1 || $quantity > 99) throw new RuntimeException('Biến thể hoặc số lượng không hợp lệ.');
        if ($this->userId() !== null) {
            $cartId = $this->getOrCreateMemberCart();
            $this->db->beginTransaction();
            try {
                $variant = $this->activeVariantLocked($variantId);
                if (!$variant) throw new RuntimeException('Sản phẩm không còn khả dụng.');
                $q = $this->db->prepare('SELECT quantity FROM cart_items WHERE cart_id=? AND variant_id=? FOR UPDATE');
                $q->execute([$cartId, $variantId]);
                $current = (int)($q->fetchColumn() ?: 0);
                $next = $current + $quantity;
                if ($next > (int)$variant['stock_quantity']) throw new RuntimeException('Số lượng vượt quá tồn kho hiện tại.');
                if ($current > 0) {
                    $q = $this->db->prepare('UPDATE cart_items SET quantity=?, updated_at=NOW() WHERE cart_id=? AND variant_id=?');
                    $q->execute([$next, $cartId, $variantId]);
                } else {
                    $q = $this->db->prepare('INSERT INTO cart_items(cart_id,variant_id,quantity) VALUES(?,?,?)');
                    $q->execute([$cartId, $variantId, $next]);
                }
                $this->db->commit();
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                throw $e;
            }
        } else {
            $variant = $this->activeVariant($variantId);
            if (!$variant) throw new RuntimeException('Sản phẩm không còn khả dụng.');
            $current = (int)($_SESSION['cart'][$variantId] ?? 0);
            $next = $current + $quantity;
            if ($next > (int)$variant['stock_quantity']) throw new RuntimeException('Số lượng vượt quá tồn kho hiện tại.');
            $_SESSION['cart'][$variantId] = $next;
        }
        return ['cart_count'=>$this->count(), 'subtotal'=>$this->subtotal()];
    }

    public function update(int $variantId, int $quantity): array
    {
        if ($variantId < 1) throw new RuntimeException('Biến thể không hợp lệ.');
        if ($quantity <= 0) return $this->remove($variantId);
        if ($quantity > 99) throw new RuntimeException('Mỗi biến thể chỉ được đặt tối đa 99 sản phẩm trong một lần cập nhật.');
        if ($this->userId() !== null) {
            $cartId = $this->getOrCreateMemberCart();
            $this->db->beginTransaction();
            try {
                $variant = $this->activeVariantLocked($variantId);
                if (!$variant) throw new RuntimeException('Sản phẩm không còn khả dụng.');
                if ($quantity > (int)$variant['stock_quantity']) throw new RuntimeException('Số lượng yêu cầu vượt quá tồn kho (còn '.$variant['stock_quantity'].').');
                $q = $this->db->prepare('UPDATE cart_items SET quantity=?, updated_at=NOW() WHERE cart_id=? AND variant_id=?');
                $q->execute([$quantity, $cartId, $variantId]);
                if ($q->rowCount() === 0) {
                    $exists = $this->db->prepare('SELECT id FROM cart_items WHERE cart_id=? AND variant_id=?');
                    $exists->execute([$cartId, $variantId]);
                    if (!$exists->fetchColumn()) throw new RuntimeException('Sản phẩm không có trong giỏ hàng.');
                }
                $this->db->commit();
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                throw $e;
            }
        } else {
            $variant = $this->activeVariant($variantId);
            if (!$variant) throw new RuntimeException('Sản phẩm không còn khả dụng.');
            if ($quantity > (int)$variant['stock_quantity']) throw new RuntimeException('Số lượng yêu cầu vượt quá tồn kho (còn '.$variant['stock_quantity'].').');
            if (!array_key_exists($variantId, $_SESSION['cart'])) throw new RuntimeException('Sản phẩm không có trong giỏ hàng.');
            $_SESSION['cart'][$variantId] = $quantity;
        }
        return ['cart_count'=>$this->count(), 'subtotal'=>$this->subtotal(), 'unit_price'=>(float)$variant['price'], 'line_total'=>round((float)$variant['price']*$quantity,2)];
    }

    public function remove(int $variantId): array
    {
        if ($variantId < 1) throw new RuntimeException('Biến thể không hợp lệ.');
        if ($this->userId() !== null) {
            $cartId = $this->getOrCreateMemberCart();
            $q = $this->db->prepare('DELETE FROM cart_items WHERE cart_id=? AND variant_id=?');
            $q->execute([$cartId, $variantId]);
        } else {
            unset($_SESSION['cart'][$variantId]);
        }
        return ['cart_count'=>$this->count(), 'subtotal'=>$this->subtotal()];
    }

    public function clear(): void
    {
        if ($this->userId() !== null) {
            $cartId = $this->getOrCreateMemberCart();
            $q = $this->db->prepare('DELETE FROM cart_items WHERE cart_id=?');
            $q->execute([$cartId]);
        }
        $_SESSION['cart'] = [];
    }

    public function getItems(): array
    {
        if ($this->userId() !== null) {
            $cartId = $this->getOrCreateMemberCart();
            // Dọn các biến thể đã ngừng bán hoặc hết hàng để chúng không chặn checkout.
            $q = $this->db->prepare("DELETE ci FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id JOIN products p ON p.id=v.product_id WHERE ci.cart_id=? AND (v.status<>'active' OR p.status<>'active' OR v.stock_quantity<=0)");
            $q->execute([$cartId]);
            $q = $this->db->prepare($this->itemSelect()." WHERE ci.cart_id=? AND v.status='active' AND p.status='active' AND v.stock_quantity>0 ORDER BY ci.created_at DESC");
            $q->execute([$cartId]);
            $items = $q->fetchAll();
            foreach ($items as &$item) {
                $available = (int)$item['stock_quantity'];
                $quantity = min((int)$item['quantity'], $available);
                if ($quantity <= 0) {
                    $delete = $this->db->prepare('DELETE FROM cart_items WHERE cart_id=? AND variant_id=?');
                    $delete->execute([$cartId, (int)$item['variant_id']]);
                    continue;
                }
                if ($quantity !== (int)$item['quantity']) {
                    $update = $this->db->prepare('UPDATE cart_items SET quantity=?,updated_at=NOW() WHERE cart_id=? AND variant_id=?');
                    $update->execute([$quantity, $cartId, (int)$item['variant_id']]);
                    $item['quantity'] = $quantity;
                }
                $item['line_total'] = round((float)$item['price'] * $quantity, 2);
            }
            unset($item);
            return $items;
        }

        $items = [];
        foreach ($_SESSION['cart'] as $variantId => $quantity) {
            $q = $this->db->prepare($this->itemSelect().' WHERE v.id=? AND v.status=\'active\' AND p.status=\'active\' LIMIT 1');
            $q->execute([(int)$variantId]);
            $row = $q->fetch();
            if (!$row) { unset($_SESSION['cart'][$variantId]); continue; }
            $row['quantity'] = min((int)$quantity, (int)$row['stock_quantity']);
            if ($row['quantity'] <= 0) { unset($_SESSION['cart'][$variantId]); continue; }
            // Hiệu chỉnh giỏ nếu tồn kho đã giảm kể từ lần thêm trước.
            $_SESSION['cart'][$variantId] = $row['quantity'];
            $row['line_total'] = (float)$row['price'] * $row['quantity'];
            $items[] = $row;
        }
        return $items;
    }

    public function subtotal(): float
    {
        $sum = 0.0;
        foreach ($this->getItems() as $item) $sum += (float)$item['price'] * (int)$item['quantity'];
        return round($sum, 2);
    }

    public function count(): int
    {
        if ($this->userId() !== null) {
            return array_sum(array_map(static fn(array $item): int => (int)$item['quantity'], $this->getItems()));
        }
        return array_sum(array_map('intval', $_SESSION['cart'] ?? []));
    }

    /** Gọi ngay sau khi đăng nhập/đăng ký thành công, gộp số lượng vào giỏ DB. */
    public function mergeSessionIntoMember(): void
    {
        if ($this->userId() === null || empty($_SESSION['cart'])) return;
        $cartId = $this->getOrCreateMemberCart();
        $this->db->beginTransaction();
        try {
            foreach ($_SESSION['cart'] as $variantId => $quantity) {
                $variant = $this->activeVariant((int)$variantId);
                if (!$variant || (int)$quantity <= 0) continue;
                $q = $this->db->prepare('SELECT quantity FROM cart_items WHERE cart_id=? AND variant_id=? FOR UPDATE');
                $q->execute([$cartId, (int)$variantId]);
                $current = (int)($q->fetchColumn() ?: 0);
                $next = min((int)$variant['stock_quantity'], $current + (int)$quantity);
                if ($next <= 0) continue;
                if ($current > 0) {
                    $up = $this->db->prepare('UPDATE cart_items SET quantity=?,updated_at=NOW() WHERE cart_id=? AND variant_id=?');
                    $up->execute([$next, $cartId, (int)$variantId]);
                } else {
                    $ins = $this->db->prepare('INSERT INTO cart_items(cart_id,variant_id,quantity) VALUES(?,?,?)');
                    $ins->execute([$cartId, (int)$variantId, $next]);
                }
            }
            $this->db->commit();
            $_SESSION['cart'] = [];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Giỏ thành viên luôn có tối đa một cart active. */
    private function getOrCreateMemberCart(): int
    {
        $userId = $this->userId();
        if ($userId === null) throw new RuntimeException('Cần đăng nhập để dùng giỏ thành viên.');
        $q = $this->db->prepare("SELECT id FROM carts WHERE user_id=? AND status='active' ORDER BY id DESC LIMIT 1");
        $q->execute([$userId]);
        $id = (int)($q->fetchColumn() ?: 0);
        if ($id > 0) return $id;
        $q = $this->db->prepare("INSERT INTO carts(user_id,status,expires_at) VALUES(?,'active',DATE_ADD(NOW(), INTERVAL 30 DAY))");
        $q->execute([$userId]);
        return (int)$this->db->lastInsertId();
    }

    private function activeVariantLocked(int $id): ?array
    {
        $q = $this->db->prepare("SELECT v.id,v.product_id,v.price,v.stock_quantity,v.size_ml,v.sku,p.name FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? AND v.status='active' AND p.status='active' LIMIT 1 FOR UPDATE");
        $q->execute([$id]);
        $row = $q->fetch();
        return $row ?: null;
    }

    private function activeVariant(int $id): ?array
    {
        $q = $this->db->prepare("SELECT v.id,v.product_id,v.price,v.stock_quantity,v.size_ml,v.sku,p.name FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? AND v.status='active' AND p.status='active' LIMIT 1");
        $q->execute([$id]);
        $row = $q->fetch();
        return $row ?: null;
    }

    private function itemSelect(): string
    {
        return "SELECT ci.id AS cart_item_id,ci.variant_id,ci.quantity,v.size_ml,v.sku AS variant_sku,v.price,v.compare_price,v.stock_quantity,v.weight_gram,p.id AS product_id,p.name AS product_name,p.slug,p.sku AS product_sku,COALESCE(pi.image_path,'assets/img/perfume-placeholder.svg') AS image_path FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id JOIN products p ON p.id=v.product_id LEFT JOIN product_images pi ON pi.id=(SELECT pi2.id FROM product_images pi2 WHERE pi2.product_id=p.id ORDER BY pi2.is_primary DESC,pi2.sort_order ASC,pi2.id ASC LIMIT 1)";
    }

    private function userId(): ?int
    {
        $id = (int)($_SESSION['user']['id'] ?? 0);
        return $id > 0 ? $id : null;
    }
}
