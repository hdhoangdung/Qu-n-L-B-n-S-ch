SET NAMES utf8mb4;
USE `quan_ly_ban_sach`;

-- Idempotent sample catalog expansion. Cover images are served by Open Library.
UPDATE `SACH`
SET `HinhAnh` = 'https://covers.openlibrary.org/b/isbn/9780062316110-L.jpg?default=false'
WHERE `TenSach` LIKE 'Sapiens:%' AND (`HinhAnh` IS NULL OR `HinhAnh` = '');

UPDATE `SACH`
SET `HinhAnh` = 'https://covers.openlibrary.org/b/isbn/9780132350884-L.jpg?default=false'
WHERE `TenSach` LIKE 'Clean Code%' AND (`HinhAnh` IS NULL OR `HinhAnh` = '');

-- Restore real, matching covers for the original Vietnamese catalog entries.
UPDATE `SACH` SET `HinhAnh` = 'https://cdn1.fahasa.com/media/catalog/product/n/x/nxbtre_full_06402022_014041.jpg'
WHERE `TenSach` LIKE 'Mắt Biếc%' AND (`HinhAnh` IS NULL OR `HinhAnh` = '' OR `HinhAnh` LIKE 'https://books.google.com/books/content%');
UPDATE `SACH` SET `HinhAnh` = 'https://cdn0.fahasa.com/media/catalog/product/i/m/image_195509_1_20306.jpg'
WHERE `TenSach` LIKE 'Cho Tôi Xin Một Vé Đi Tuổi Thơ%' AND (`HinhAnh` IS NULL OR `HinhAnh` = '' OR `HinhAnh` LIKE 'https://books.google.com/books/content%');
UPDATE `SACH` SET `HinhAnh` = 'https://www.netabooks.vn/Data/Sites/1/Product/72168/dac-nhan-tam-how-to-win-friends-and-influence-people.jpg'
WHERE `TenSach` LIKE 'Đắc Nhân Tâm%' AND (`HinhAnh` IS NULL OR `HinhAnh` = '' OR `HinhAnh` LIKE 'https://books.google.com/books/content%');
UPDATE `SACH` SET `HinhAnh` = 'https://www.netabooks.vn/Data/Sites/1/Product/2625/tuoi-tre-dang-gia-bao-nhieu-3.jpg'
WHERE `TenSach` LIKE 'Tuổi Trẻ Đáng Giá Bao Nhiêu%' AND (`HinhAnh` IS NULL OR `HinhAnh` = '' OR `HinhAnh` LIKE 'https://books.google.com/books/content%');
UPDATE `SACH` SET `HinhAnh` = 'https://cdn1.fahasa.com/media/catalog/product/t/r/truyen_kieu_sach_tranh_bia_1.jpg'
WHERE `TenSach` LIKE 'Truyện Kiều%' AND (`HinhAnh` IS NULL OR `HinhAnh` = '' OR `HinhAnh` LIKE 'https://books.google.com/books/content%');
UPDATE `SACH` SET `HinhAnh` = 'https://cdn1.fahasa.com/media/catalog/product/d/e/de-men-phieu-luu-ki_bia-cung_to.jpg'
WHERE `TenSach` LIKE 'Dế Mèn Phiêu Lưu Ký%' AND (`HinhAnh` IS NULL OR `HinhAnh` = '' OR `HinhAnh` LIKE 'https://books.google.com/books/content%');

INSERT INTO `TAC_GIA` (`TenTacGia`)
SELECT source.`TenTacGia`
FROM (
  SELECT 'James Clear' AS `TenTacGia` UNION ALL
  SELECT 'Paulo Coelho' UNION ALL
  SELECT 'Antoine de Saint-Exupéry' UNION ALL
  SELECT 'Jane Austen' UNION ALL
  SELECT 'Frank Herbert' UNION ALL
  SELECT 'Walter Isaacson' UNION ALL
  SELECT 'Eric Freeman' UNION ALL
  SELECT 'Elisabeth Robson' UNION ALL
  SELECT 'Daniel Kahneman' UNION ALL
  SELECT 'Eric Ries' UNION ALL
  SELECT 'Morgan Housel' UNION ALL
  SELECT 'Viktor E. Frankl' UNION ALL
  SELECT 'David Thomas' UNION ALL
  SELECT 'Andrew Hunt'
) AS source
WHERE NOT EXISTS (
  SELECT 1 FROM `TAC_GIA` author WHERE author.`TenTacGia` = source.`TenTacGia`
);

INSERT INTO `SACH` (`TenSach`, `ISBN`, `GiaNhap`, `GiaBan`, `SoLuongTon`, `MoTa`, `HinhAnh`, `TrangThai`, `MaTheLoai`)
SELECT source.`TenSach`, source.`ISBN`, source.`GiaNhap`, source.`GiaBan`, 12, source.`MoTa`,
       CONCAT('https://covers.openlibrary.org/b/isbn/', source.`ISBN`, '-L.jpg?default=false'),
       'DangKinhDoanh', category.`MaTheLoai`
FROM (
  SELECT 'Atomic Habits: Thay Đổi Tí Hon, Hiệu Quả Bất Ngờ' AS `TenSach`, '9780735211292' AS `ISBN`, 145000.00 AS `GiaNhap`, 235000.00 AS `GiaBan`, 'Những thay đổi nhỏ mỗi ngày có thể tạo nên kết quả lớn và bền vững.' AS `MoTa`, 'Kỹ năng sống' AS `TenTheLoai` UNION ALL
  SELECT 'Nhà Giả Kim', '9780061122415', 125000.00, 205000.00, 'Hành trình theo đuổi kho báu và lắng nghe tiếng gọi của ước mơ.', 'Văn học' UNION ALL
  SELECT 'Hoàng Tử Bé', '9780156012195', 85000.00, 145000.00, 'Câu chuyện giàu tưởng tượng về tình bạn, sự trưởng thành và cách nhìn thế giới.', 'Thiếu nhi' UNION ALL
  SELECT 'Kiêu Hãnh Và Định Kiến', '9780141439518', 135000.00, 215000.00, 'Tiểu thuyết kinh điển về gia đình, tình yêu và những định kiến xã hội.', 'Văn học' UNION ALL
  SELECT 'Dune: Xứ Cát', '9780441172719', 195000.00, 315000.00, 'Thiên sử thi khoa học viễn tưởng giữa sa mạc Arrakis và cuộc tranh giành quyền lực.', 'Văn học' UNION ALL
  SELECT 'Steve Jobs', '9781451648539', 240000.00, 385000.00, 'Chân dung và hành trình sáng tạo của nhà đồng sáng lập Apple, dựa trên nhiều cuộc phỏng vấn.', 'Kinh tế' UNION ALL
  SELECT 'Clean Architecture: Kiến Trúc Phần Mềm', '9780134494166', 255000.00, 399000.00, 'Nguyên tắc thiết kế hệ thống phần mềm dễ bảo trì và độc lập với công nghệ.', 'Công nghệ thông tin' UNION ALL
  SELECT 'Head First Design Patterns', '9781492078005', 245000.00, 389000.00, 'Giới thiệu các mẫu thiết kế phần mềm bằng ví dụ và hình minh họa trực quan.', 'Công nghệ thông tin' UNION ALL
  SELECT 'Tư Duy Nhanh Và Chậm', '9780374533557', 205000.00, 329000.00, 'Khám phá hai hệ thống tư duy và cách chúng ảnh hưởng đến phán đoán, quyết định.', 'Kinh tế' UNION ALL
  SELECT 'Khởi Nghiệp Tinh Gọn', '9780307887894', 175000.00, 275000.00, 'Phương pháp thử nghiệm nhanh để xây dựng sản phẩm và mô hình kinh doanh.', 'Kinh tế' UNION ALL
  SELECT 'Tâm Lý Học Về Tiền', '9780857197689', 155000.00, 249000.00, 'Những câu chuyện về cách mỗi người suy nghĩ, lựa chọn và ứng xử với tiền bạc.', 'Kinh tế' UNION ALL
  SELECT 'Đi Tìm Lẽ Sống', '9780807014295', 120000.00, 195000.00, 'Hồi ký của Viktor Frankl về ý chí sống và việc tìm thấy ý nghĩa trong nghịch cảnh.', 'Kỹ năng sống' UNION ALL
  SELECT 'The Pragmatic Programmer: Lập Trình Viên Thực Thụ', '9780135957059', 275000.00, 429000.00, 'Kinh nghiệm thực tế để viết phần mềm linh hoạt, hữu ích và dễ bảo trì.', 'Công nghệ thông tin'
) AS source
JOIN `THE_LOAI` category ON category.`TenTheLoai` = source.`TenTheLoai`
WHERE NOT EXISTS (SELECT 1 FROM `SACH` book WHERE book.`ISBN` = source.`ISBN`);

INSERT IGNORE INTO `SACH_TAC_GIA` (`MaSach`, `MaTacGia`)
SELECT book.`MaSach`, author.`MaTacGia`
FROM `SACH` book
JOIN (
  SELECT '9780735211292' AS `ISBN`, 'James Clear' AS `TenTacGia` UNION ALL
  SELECT '9780061122415', 'Paulo Coelho' UNION ALL
  SELECT '9780156012195', 'Antoine de Saint-Exupéry' UNION ALL
  SELECT '9780141439518', 'Jane Austen' UNION ALL
  SELECT '9780441172719', 'Frank Herbert' UNION ALL
  SELECT '9781451648539', 'Walter Isaacson' UNION ALL
  SELECT '9780134494166', 'Robert C. Martin' UNION ALL
  SELECT '9781492078005', 'Eric Freeman' UNION ALL
  SELECT '9781492078005', 'Elisabeth Robson' UNION ALL
  SELECT '9780374533557', 'Daniel Kahneman' UNION ALL
  SELECT '9780307887894', 'Eric Ries' UNION ALL
  SELECT '9780857197689', 'Morgan Housel' UNION ALL
  SELECT '9780807014295', 'Viktor E. Frankl' UNION ALL
  SELECT '9780135957059', 'David Thomas' UNION ALL
  SELECT '9780135957059', 'Andrew Hunt'
) AS source ON source.`ISBN` = book.`ISBN`
JOIN `TAC_GIA` author ON author.`TenTacGia` = source.`TenTacGia`;
