# Graph Report - Quản lý bán sách  (2026-12-03)

## Corpus Check
- 36 files · ~27,313 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 164 nodes · 221 edges · 32 communities (7 shown, 25 thin omitted)
- Extraction: 83% EXTRACTED · 17% INFERRED · 0% AMBIGUOUS · INFERRED: 38 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- helpers.php
- ERD_Quan_Ly_Ban_Sach.md
- services.php
- run_tests.php
- 4. Thiết kế chi tiết từng bảng
- 7. Trạng thái và quy tắc dữ liệu
- Phần Mềm Quản Lý Bán Sách (Trực tiếp & Online)
- get_db_connection

## God Nodes (most connected - your core abstractions)
1. `4. Thiết kế chi tiết từng bảng` - 15 edges
2. `6. Quy trình nghiệp vụ – Đọc ERD để biết chương trình phải làm gì` - 10 edges
3. `url()` - 9 edges
4. `render_admin_header()` - 9 edges
5. `7. Trạng thái và quy tắc dữ liệu` - 9 edges
6. `require_admin()` - 8 edges
7. `db_for_update()` - 8 edges
8. `require_staff()` - 7 edges
9. `e()` - 7 edges
10. `ensure_customer_cart()` - 7 edges

## Surprising Connections (you probably didn't know these)
- `{closure#6}()` --calls--> `create_import_receipt()`  [INFERRED]
  tests/run_tests.php → includes/services.php
- `{closure#1}()` --calls--> `register_customer()`  [INFERRED]
  tests/run_tests.php → includes/services.php
- `{closure#2}()` --calls--> `register_customer()`  [INFERRED]
  tests/run_tests.php → includes/services.php
- `{closure#4}()` --calls--> `add_to_cart()`  [INFERRED]
  tests/run_tests.php → includes/services.php
- `{closure#5}()` --calls--> `add_to_cart()`  [INFERRED]
  tests/run_tests.php → includes/services.php

## Import Cycles
- None detected.

## Communities (32 total, 25 thin omitted)

### Community 0 - "helpers.php"
Cohesion: 0.11
Nodes (26): current_customer(), current_staff(), is_admin(), login_customer(), login_staff(), require_admin(), require_customer(), require_staff() (+18 more)

### Community 1 - "ERD_Quan_Ly_Ban_Sach.md"
Cohesion: 0.07
Nodes (29): 10. Thứ tự triển khai phần mềm, 11. Checklist kiểm thử nghiệp vụ, 12. Kết luận, 1.1. Mục tiêu, 1.2. Phạm vi không thực hiện, 1. Mô tả bài toán, 2.1. Ký hiệu, 2.2. Quy ước dữ liệu (+21 more)

### Community 2 - "services.php"
Cohesion: 0.23
Nodes (19): can_customer_review_book(), complete_online_order(), confirm_online_order(), create_direct_sale(), create_import_receipt(), db_for_update(), db_now(), ensure_customer_cart() (+11 more)

### Community 3 - "run_tests.php"
Cohesion: 0.13
Nodes (15): add_to_cart(), cancel_order(), submit_review(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#15}() (+7 more)

### Community 4 - "4. Thiết kế chi tiết từng bảng"
Cohesion: 0.13
Nodes (15): 4.10. `DON_HANG` – Đơn hàng, 4.11. `CHI_TIET_DON_HANG` – Chi tiết đơn hàng, 4.12. `GIO_HANG` – Giỏ hàng, 4.13. `CHI_TIET_GIO_HANG` – Chi tiết giỏ hàng, 4.14. `DANH_GIA` – Đánh giá sách, 4.1. `THE_LOAI` – Thể loại sách, 4.2. `TAC_GIA` – Tác giả, 4.3. `SACH` – Sách (+7 more)

### Community 5 - "7. Trạng thái và quy tắc dữ liệu"
Cohesion: 0.22
Nodes (9): 7.1. Trạng thái sách, 7.2. Trạng thái tài khoản, 7.3. Chức vụ nhân viên, 7.4. Hình thức mua, 7.5. Trạng thái đơn hàng, 7.6. Trạng thái thanh toán, 7.7. Phương thức thanh toán, 7.8. Các ràng buộc bắt buộc (+1 more)

### Community 6 - "Phần Mềm Quản Lý Bán Sách (Trực tiếp & Online)"
Cohesion: 0.40
Nodes (4): 1. Cài đặt nhanh trên XAMPP, 2. Tài khoản mẫu (mật khẩu mặc định: `123456`), 3. Kiểm thử tự động, Phần Mềm Quản Lý Bán Sách (Trực tiếp & Online)

## Knowledge Gaps
- **25 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `4. Thiết kế chi tiết từng bảng` connect `4. Thiết kế chi tiết từng bảng` to `ERD_Quan_Ly_Ban_Sach.md`?**
  _High betweenness centrality (0.054) - this node is a cross-community bridge._
- **Are the 5 inferred relationships involving `url()` (e.g. with `require_admin()` and `render_admin_footer()`) actually correct?**
  _`url()` has 5 INFERRED edges - model-reasoned connections that need verification._
- **Should `helpers.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10810810810810811 - nodes in this community are weakly interconnected._
- **Why does `{closure#3}()` connect `helpers.php` to `run_tests.php`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Are the 7 inferred relationships involving `render_admin_header()` (e.g. with `require_admin()` and `is_admin()`) actually correct?**
  _`render_admin_header()` has 7 INFERRED edges - model-reasoned connections that need verification._
- **Should `ERD_Quan_Ly_Ban_Sach.md` be split into smaller, more focused modules?**
  _Cohesion score 0.06666666666666667 - nodes in this community are weakly interconnected._
- **Why does `{closure#14}()` connect `helpers.php` to `run_tests.php`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._