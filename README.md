# Hương - Website thương mại điện tử nước hoa
# Link Demo: https://huongstore.infinityfree.me
Bộ khung **Giai đoạn 1**: cấu trúc thư mục, core MVC, router, cấu hình PDO, `.htaccess`, schema MySQL và dữ liệu mẫu ban đầu. Các chức năng khách hàng/admin sẽ được triển khai theo từng giai đoạn tiếp theo, không giả vờ rằng một bộ khung là sàn TMĐT hoàn chỉnh.

## Yêu cầu
- XAMPP có PHP 8.1+ và MySQL/MariaDB
- Composer 2
- Apache bật `mod_rewrite`

## Cài đặt trên Windows
1. Giải nén thư mục `huong` vào `C:\\xampp\\htdocs\\huong`.
2. Mở XAMPP Control Panel, bật Apache và MySQL.
3. Mở phpMyAdmin tại `http://localhost/phpmyadmin`, tạo/import database bằng cách import `database/huong_shop.sql`. File này đã tạo database `huong_shop`.
4. Mở CMD tại `C:\\xampp\\htdocs\\huong`, chạy:
   ```bash
   composer install
   ```
5. Sao chép `.env.example` thành `.env`, sau đó cập nhật thông tin DB và SMTP khi cần.
6. Truy cập `http://localhost/huong/public/` để kiểm tra khung MVC.

### URL không có `/public`
Để dùng chính xác `http://localhost/huong`, cần cấu hình Apache `DocumentRoot`/Alias trỏ vào `C:\\xampp\\htdocs\\huong\\public`, hoặc đặt một `.htaccess` ở thư mục gốc để chuyển tiếp vào `public`. Bộ khung có file `.htaccess` ở cả root và `public`. Cấu hình XAMPP mặc định có thể không cho phép override nếu `AllowOverride None`; bật `AllowOverride All` cho thư mục htdocs.

## Tài khoản quản trị
Tài khoản admin sẽ được tạo ở giai đoạn Admin. Chưa tạo mật khẩu mặc định trong giai đoạn 1 để tránh phát hành một tài khoản quản trị dễ đoán.

## Cấu trúc chính
- `app/Core`: Router, Controller, View, Database, CSRF
- `app/Controllers`: controller
- `app/Models`: model
- `app/Views`: template
- `config`: cấu hình ứng dụng và database
- `database`: schema và seed data
- `public`: entry point, assets, uploads
- `storage/logs`: log ứng dụng

## Lưu ý
- Không commit `.env` hoặc thông tin SMTP/thanh toán lên Git.
- Bản hiện tại là giai đoạn 1, chưa bật checkout/thanh toán thật.

## Giai đoạn 2: Layout, xác thực và trang chủ

Bản cập nhật gồm header/footer responsive, Swiper banner, danh mục và các khối sản phẩm, tìm kiếm autocomplete, newsletter AJAX và luồng đăng ký/đăng nhập/quên mật khẩu. Xem `README_GIAI_DOAN_2.md` để biết route và hướng dẫn SMTP. Trước khi dùng, chạy `composer install`, cấu hình `.env` và import `database/migrations/phase2_auth.sql`.

## Giai đoạn 3 — Module Sản phẩm

Xem `README_GIAI_DOAN_3.md` để cập nhật file, chạy migration `database/migrations/phase3_products.sql` và test danh sách, bộ lọc, autocomplete, trang chi tiết, biến thể, giỏ hàng AJAX, yêu thích và SEO.

## Giai đoạn 4 — Giỏ hàng, Checkout, Payment & Email

Xem `README_GIAI_DOAN_4.md` để áp dụng migration `database/migrations/phase4_checkout.sql`, cấu hình SMTP/VietQR/VNPay sandbox và chạy flow test guest/member. Giai đoạn này chưa được tích hợp giao dịch tiền thật; chuyển khoản VietQR cần đối soát thủ công và VNPay phải được kiểm thử trên merchant sandbox.


## Giai đoạn 5: Customer Account, Wishlist & Reviews

Xem [`README_GIAI_DOAN_5.md`](README_GIAI_DOAN_5.md) để chạy migration, cấu hình GD/mbstring và làm theo test case cho tài khoản, sổ địa chỉ, đơn hàng, wishlist, review và điểm thưởng. Chạy `database/migrations/phase5_accounts_reviews.sql` đúng một lần sau Giai đoạn 4.

Bảng testcase độc lập: [`TEST_CASE_GIAI_DOAN_5.md`](TEST_CASE_GIAI_DOAN_5.md).

## Giai đoạn 6 – Admin

Khu quản trị `/admin` có middleware role `admin`/`staff`, dashboard Chart.js, CRUD sản phẩm và catalog, import CSV có rollback, quản lý tồn kho, đơn hàng/timeline/in hóa đơn, duyệt và phản hồi review, coupon, banner/bài viết, người dùng, cấu hình ship và báo cáo. Xem `README_GIAI_DOAN_6.md` cùng `TEST_CASE_GIAI_DOAN_6.md`. Chạy `database/migrations/phase6_admin.sql` một lần sau các migration giai đoạn trước.

## Giai đoạn 7 — SEO, quiz, so sánh, trang nội dung và kiểm thử

### Cập nhật
1. Sao lưu thư mục dự án và database `huong_shop`.
2. Cập nhật mã nguồn Giai đoạn 7 vào `C:\xampp\htdocs\huong` (không ghi đè `.env` đang dùng).
3. Trong phpMyAdmin, chọn `huong_shop` và chạy **một lần** `database/migrations/phase7_seo_features.sql`. Migration chỉ tạo bảng `contact_messages`; không import lại `database/huong_shop.sql` vì schema gốc có lệnh `DROP TABLE`.
4. Truy cập `http://localhost/huong` và kiểm tra các route bên dưới.
5. Chạy checklist `TEST_CASE_GIAI_DOAN_7.md`. Chỉ đánh dấu PASS sau khi test thực tế.

### Route Giai đoạn 7
| Method | Route | Mục đích |
|---|---|---|
| GET | `/sitemap.xml` | Sitemap XML động, sản phẩm active và blog published |
| GET | `/robots.txt` | Quy tắc crawler và liên kết sitemap |
| GET | `/gioi-thieu` | Giới thiệu Hương |
| GET | `/chinh-sach/doi-tra` | Chính sách đổi trả |
| GET | `/chinh-sach/bao-hanh` | Chính sách bảo hành |
| GET | `/chinh-sach/van-chuyen` | Chính sách vận chuyển |
| GET | `/chinh-sach/bao-mat` | Chính sách bảo mật |
| GET/POST | `/lien-he` | Form liên hệ; lưu DB vào `contact_messages` |
| GET | `/blog` | Danh sách bài đã xuất bản |
| GET | `/blog/{slug}` | Chi tiết bài blog và schema Article |
| GET/POST | `/quiz` | Quiz 6 câu và tối đa 3 gợi ý sản phẩm |
| GET | `/so-sanh` | Bảng so sánh trong session |
| POST | `/so-sanh/{id}/them` | Thêm sản phẩm; giới hạn 3 và kiểm tra CSRF |
| POST | `/so-sanh/{id}/xoa` | Bỏ một sản phẩm khỏi so sánh |
| POST | `/so-sanh/xoa-het` | Xóa danh sách so sánh |

### SEO / structured data
- Layout có title, meta description, canonical, Open Graph, Twitter card và Organization JSON-LD.
- Chi tiết sản phẩm có Product và BreadcrumbList; bài blog có Article và BreadcrumbList.
- Sitemap dùng URL theo `APP_URL`; ở local `http://localhost/huong` không phải môi trường để gửi lập chỉ mục. Khi lên production, đổi `APP_URL` sang domain HTTPS thật và kiểm tra canonical/sitemap trước khi submit Search Console.
- `robots.txt` là route động, không tạo file vật lý cùng tên trong `public` nếu muốn router xử lý.

### Tài khoản admin / tài khoản test
- Email admin có trong seed: `admin@huong.vn` (role `admin`). File seed chỉ chứa password hash; **không có mật khẩu dạng chữ được xác nhận để ghi vào README**. Nếu không biết mật khẩu, dùng luồng quên mật khẩu sau khi cấu hình SMTP, hoặc đặt lại mật khẩu bằng quy trình quản trị local có kiểm soát.
- Tài khoản khách kiểm thử: tạo qua `/dang-ky` bằng email do người kiểm thử kiểm soát; không dùng tài khoản khách thật cho test.
- Kiểm thử phân quyền nên có thêm một tài khoản `staff` và một `customer`; chỉ thay role trực tiếp trong database local/staging có backup. Không đưa tài khoản/mật khẩu mẫu dễ đoán lên production.

### Cấu hình Gmail và VNPay
- Gmail SMTP: `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_ENCRYPTION=tls`, `MAIL_USERNAME` là địa chỉ Gmail; `MAIL_PASSWORD` phải là **Google App Password** (không phải mật khẩu đăng nhập Gmail). Bật xác minh 2 bước và tạo App Password nếu tài khoản đủ điều kiện. Không commit `.env`, không dán App Password vào mã nguồn.
- VNPay: điền `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`, URL sandbox và return/IPN URL đúng theo thông tin merchant được cấp. `localhost` không nhận được IPN từ hệ thống bên ngoài; dùng tunnel/staging có HTTPS được kiểm soát để kiểm thử callback. Không chuyển sang URL production/khóa thật trước khi nghiệm thu bảo mật và giao dịch thử.
- Contact hiện **lưu DB**, chưa gửi email tự động. Để gửi email, cần triển khai thêm MailService, cấu hình SMTP và kiểm tra gửi lỗi/ghi log.

### Trạng thái nghiệm thu
Mã Giai đoạn 7 bổ sung các route và giao diện trên, nhưng việc chạy trên XAMPP/database của bạn, xác minh tài khoản, quét bảo mật thực tế và điểm Lighthouse chưa được xác nhận từ môi trường này. Hãy dùng `TEST_CASE_GIAI_DOAN_7.md` để ghi PASS/FAIL; không coi mục tiêu Lighthouse mobile >85 là đạt cho đến khi có báo cáo đo thực tế.

### Build minify CSS/JS (tùy chọn trước nghiệm thu hiệu năng)
Máy phát triển cần Node.js/npm và kết nối mạng ở lần cài đầu:

```powershell
cd C:\xampp\htdocs\huong
npm install
npm run build
```

Lệnh tạo `public/assets/css/style.min.css` và `public/assets/js/app.min.js`; layout tự dùng file minified khi chúng tồn tại, nếu chưa build sẽ dùng file gốc. Sau khi cập nhật CSS/JS, chạy lại `npm run build`. Chỉ đánh giá Lighthouse sau khi build xong và test hồi quy giao diện.
