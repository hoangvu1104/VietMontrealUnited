# CODEX PROGRESS — dữ liệu thật CLB

Ngày: 2026-09-29, America/Toronto.

## Phạm vi đã thống nhất

Yêu cầu ban đầu reset database development. Kết nối local vmuuser bị MySQL từ chối. Người dùng sau đó xác nhận database đang ở GoDaddy và yêu cầu tạo mới toàn bộ để tự upload. Vì vậy kết quả bàn giao là **bộ cài database mới + source website**, đã kiểm thử bằng MariaDB 10.4 trên instance riêng 127.0.0.1:3311. Không truy cập, xóa hoặc thay đổi database GoDaddy.

## Dữ liệu mẫu và reset

Script `scripts/reset-sample-and-import-real-players.php` có transaction, backup riêng tư, kiểm tra dữ liệu nhận diện mẫu, bảo toàn Admin/cấu hình, từ chối dữ liệu lạ và từ chối reset lại roster thật. Migration DDL được tách riêng vì MySQL implicit commit.

Đã chạy reset trên fixture test (không phải GoDaddy):

| Bảng | Records đã xóa trong test |
|---|---:|
| player_match_stats | 112 |
| match_availability | 220 |
| users (chỉ PLAYER) | 24 |
| matches | 11 |
| players | 24 |

Thứ tự xóa đúng như bảng; không tắt foreign keys, không DROP/TRUNCATE. Goals/assists nằm trong player_match_stats; kết quả mẫu nằm trong matches. Tổng thống kê tính bằng query nên không có bảng tổng khác cần xóa.

Giữ nguyên mọi cột của ADMIN (gồm password hash), settings, login_attempts, schema và migrations. Không có bảng roles riêng; quyền ADMIN/PLAYER vẫn giữ trong schema. Script từ chối Admin đang liên kết player và các bảng chưa nhận diện.

Bộ cài mới không xóa records: tạo database trống với một Admin mới và cấu hình hệ thống. Admin GoDaddy cũ được giữ trong database cũ; không thể sao chép Admin cũ khi chưa có export. Mật khẩu Admin mới ngẫu nhiên trong `var/godaddy-real-roster/admin-credentials.txt`, không nằm trong source ZIP.

## Roster đã import và xác minh trên test

| Name | Jersey | Active |
|---|---|---|
| An Tran | 2 | true |
| An Vinh | 4 | true |
| Danny Truong Dan | 6 | true |
| Kevin Tran Tai | 7 | true |
| Minh Luong | 8 | true |
| Nguyen Vu Thang | 9 | true |
| Tony Vinh Tuong | 10 | true |
| Cuong Le | 11 | true |
| Vu Ngoc Hai Nam | 13 | true |
| Nguyen Nguyen | 15 | true |
| Bui Quang | 16 | true |
| Minh Tri Ng | 17 | true |
| Son Nguyen | 18 | true |
| Duy Khoa Huynh | 19 | true |
| Hoang Binh | 22 | true |
| Tim Nguyen | 23 | true |
| Steven Hoang | 24 | true |
| Kien Ho | 29 | true |
| Muriel Luong Dat | 86 | true |
| Tuan Nguyen | 99 | true |
| Steven Ha | 1 | true |

Steven Ha nhận **1** qua tìm số dương chưa dùng từ 1; không hard-code riêng theo tên. Roster nguồn vẫn chứa 99 cho cả hai người; allocator giữ số cho người xuất hiện trước. Dữ liệu SQL thực tế: 21 cầu thủ, 21 Active, 21 số áo unique, 21 tên unique, không số áo NULL/rỗng; matches/availability/stats rỗng, không Player account mẫu.

## Source đã sửa/thêm

- `app/actions.php`: Add/Edit kiểm tra số áo trùng, loại trừ chính player khi Edit, bắt lỗi 1062 do request cạnh tranh và trả validation rõ ràng.
- `app/jerseys.php`: tìm chủ số áo, assertion, allocator dùng lại cho import/thêm cầu thủ; roster resolver cho cài mới/export.
- `app/bootstrap.php`: nạp helper; loại hướng dẫn import sample khỏi thông báo lỗi.
- `database/schema.sql`: jersey_number vẫn VARCHAR(20); generated jersey_key LOWER(TRIM(...)), collation utf8mb4_bin, UNIQUE và CHECK nonempty.
- `database/migrations/002_unique_jerseys.sql`, `scripts/migrate-jerseys.php`: nâng cấp database cũ, không sửa/xóa dữ liệu để ép migration thành công.
- `database/real-players.php`: danh sách nguồn 21 người.
- `scripts/database-connection.php`: kết nối CLI dùng cấu hình hiện có.
- `scripts/reset-sample-and-import-real-players.php`: reset development có guard/transaction/backup/report.
- `scripts/install.php`: bỏ seed demo, tạo roster thật và Admin từ ADMIN_PASSWORD.
- `scripts/export-godaddy.php`: tạo SQL cài mới và mật khẩu riêng tư, từ chối ghi đè export đã có.
- `scripts/generate-sample.php`: disabled, không sinh lại SQL mẫu.
- `database/sample.sql`: chỉ còn chú thích, không có INSERT.
- `tests/fixtures/demo.sql`: fixture cũ chuyển vào tests, chỉ dùng kiểm thử explicit.
- `tests/prepare-roster.php`, `tests/real-roster.php`, `tests/reset-rollback.php`, `tests/install-real-roster.php`: kiểm thử mới.
- `README.md`, `docs/GODADDY-REAL-DATA.md`, tài liệu này: hướng dẫn cài mới và kiểm chứng.

Không có startup seeding trong bootstrap hoặc start-local. Installer mới không tạo dữ liệu demo; test fixtures không được bootstrap/install gọi. Bản ZIP/backup cũ trong var và vmu-club.zip không phải source hiện hành; dùng bộ ZIP mới được bàn giao.

## Validation

Số áo hiển thị vẫn là string, hỗ trợ Y-07, 2003, 007. SQL TRIM bỏ dấu cách đầu/cuối; LOWER so sánh không phân biệt hoa thường. UNIQUE áp dụng cả Active/Inactive. Add/Edit thông báo ví dụ `Jersey number 99 is already assigned to Tuan Nguyen.`. Database ngăn insert trùng ngay cả khi bypass application; không có precheck đơn thuần thiếu constraint.

## Build và kiểm thử

- PHP syntax lint toàn bộ PHP app/public/scripts/tests/database/config: **38 files PASS**.
- Regression HTTP `tests/workflows.php`: **253 checks PASS** trên fixture riêng.
- Roster/export/Admin HTTP/database validation: **43 checks PASS**; kiểm tra toàn bộ 21 tên trên trang Admin, Add, Edit, Edit giữ nguyên số, trùng 99, chuỗi Y-07/2003, khác hoa thường/khoảng trắng, constraint trực tiếp và dọn records thử nghiệm.
- Restart PHP test server rồi chạy lại: **43 checks PASS**, không tự seed; roster giữ nguyên 21 người.
- Reset fixture: PASS, counts đúng bảng trên; ADMIN/settings/login_attempts không đổi.
- Forced failure ở insert cầu thủ thứ 21: PASS, toàn bộ 7 bảng trở về snapshot trước reset.
- Chạy reset lại trên roster thật: PASS, bị từ chối và không đổi records.
- Đã gặp lỗi collation binary ở prepared parameter MariaDB; sửa CONVERT(? USING utf8mb4) và chạy lại thành công.
- CLI installer: PASS, tạo 21 Active và một Admin trên database trống; log `var/install-real-roster-tests.txt`.
- Source ZIP: PASS, 33 entries; đủ .htaccess và helper, không chứa database.local.php, SQL hay mật khẩu. Config mặc định trong ZIP chỉ chứa placeholder; cấu hình hosting qua database.local.php.
- Không có build frontend/compiler riêng; PHP lint và runtime HTTP là kiểm tra build thích hợp.
- Chưa kiểm tra giao diện bằng trình duyệt trực quan; kiểm tra trang Admin bằng HTTP/rendered HTML.
- Chưa chạy trên MySQL 8 hoặc PHP của GoDaddy; đã chạy MariaDB 10.4/PHP 8.4 local.

Log kiểm thử trong `var/roster-workflows-results.txt`, `var/real-roster-tests.txt`, `var/real-roster-after-restart.txt`, `var/reset-rollback-tests.txt`. Backup và report reset chỉ trong var, không upload.

## Việc còn lại / bước tiếp theo

Người dùng import `var/godaddy-real-roster/install.sql` vào database GoDaddy mới/trống; upload source ZIP mới; cập nhật cấu hình database trên hosting. Mở file credentials local, đăng nhập Admin mới và đổi mật khẩu. Kiểm tra 21 cầu thủ và duplicate 99 trên hosting theo `docs/GODADDY-REAL-DATA.md`. Không cần và không được import sample.sql. Chưa có số lượng record đã xóa trên GoDaddy vì database đó không bị thay đổi.


## Bổ sung: cầu thủ tự cập nhật ảnh đại diện

Đã hoàn tất trước khi deploy. Cầu thủ đăng nhập → bấm tên ở cuối menu → **Ảnh đại diện** → chọn ảnh → **Lưu ảnh đại diện**. Hồ sơ cá nhân cũng có nút dẫn tới trang này.

- JPG/JPEG, PNG, WebP; tối đa 2 MB. Kiểm tra upload error, kích thước, extension, MIME thực tế, cấu trúc ảnh và is_uploaded_file; không dùng tên file từ người dùng để lưu.
- Ảnh hiển thị trong account, sidebar, hồ sơ, danh sách cầu thủ và các bảng xếp hạng dùng avatar. Chưa có ảnh dùng chữ viết tắt. Form thông báo ảnh sẽ hiển thị công khai trên hồ sơ/danh sách.
- Endpoint yêu cầu đăng nhập PLAYER, CSRF và player Active; player_id chỉ lấy từ session. Không cho Admin hoặc cầu thủ đổi chủ ảnh bằng POST player_id.
- Khóa row cầu thủ trong transaction khi cập nhật. Lưu database lỗi: rollback và xóa file mới; cập nhật thành công: xóa ảnh cũ có đường dẫn do hệ thống sinh. Không xóa file tùy ý từ đường dẫn đầu vào.
- `players.photo_path` nullable VARCHAR(190); không ảnh hưởng số áo, roster, account hoặc thống kê. Upload không tự tạo tài khoản: Admin vẫn cấp tài khoản cầu thủ tại Users.

Source cập nhật: `app/actions.php`, `app/auth.php`, `app/functions.php`, `app/views/account.php`, `app/views/profile.php`, `app/views/players.php`, `app/views/layout.php`, `public/assets/club-theme.css`, `database/schema.sql`. Thêm `database/migrations/003_player_photos.sql`, `scripts/migrate-player-photos.php`, `tests/player-photos.php`, `tests/player-photos-browser.cjs`.

Bộ `var/godaddy-real-roster/install.sql` đã bổ sung cột ảnh và giữ nguyên hash Admin đã bàn giao. ZIP website được đóng gói lại. Nếu chưa import: dùng SQL mới. Nếu đã import bản trước: chỉ chạy migration 003, không import lại toàn bộ install.sql. Thư mục public/uploads cần quyền ghi của PHP; giữ .htaccess chặn file thực thi và sao lưu ảnh cùng database.

Kiểm chứng:

- Migration lần đầu và chạy lại: PASS, không thay dữ liệu cũ.
- 20 kiểm tra photo HTTP/database: PASS (own upload, giả player_id, guest, CSRF, file thiếu/giả/extension thực thi/quá 2 MB, hiển thị ảnh, thay ảnh, rollback và dọn file khi database lỗi, account bị khóa, Admin không được giả chủ ảnh).
- 43 kiểm tra roster/jersey: PASS sau thay đổi ảnh.
- 253 kiểm tra regression: PASS sau thay đổi ảnh.
- SQL GoDaddy cập nhật: import thành công vào database mới, đủ 21 Active và cột photo_path.
- PHP lint: 40 files PASS.
- Instance test cũ gặp lỗi Aria khi cấp quyền và dừng; đã tạo instance test riêng mới, chạy lại các kiểm tra trên thành công. Không thay database ngoài môi trường test.

Log: `var/player-photos-tests.txt`, `var/roster-after-photos-tests.txt`, `var/photos-regression-tests.txt`. GoDaddy chưa được thay đổi; bước tiếp theo vẫn là upload bộ mới và import/cấu hình theo hướng dẫn.

Browser Edge: PASS login, JPG upload, ảnh load thực tế, desktop 1440px/mobile 390px không tràn ngang, không lỗi JavaScript. Đã xem ảnh screenshot cả hai kích thước trong var/screenshots/player-photo-desktop.png và player-photo-mobile.png. Ảnh test đã dọn khỏi public/uploads trước đóng gói. Dịch vụ test đã dừng.


## Chạy local để duyệt trước deploy — 2026-09-29

Theo yêu cầu người dùng, đã chạy bản hiện hành tại **http://127.0.0.1:8780/** và mở tab xem thử. Chưa deploy GoDaddy.

- Database local riêng: `vmu_preview`, MariaDB trên 127.0.0.1:3312, datadir `var/local-preview-db`.
- Website local: PHP trên 127.0.0.1:8780, source public/ hiện hành.
- Admin: `admin`; cầu thủ dùng thử: `an.tran` liên kết An Tran (#2). Mật khẩu nằm trong `var/local-preview-accounts.txt`; không đưa vào log/progress hoặc gói deploy.
- Tài khoản an.tran chỉ tồn tại local; SQL GoDaddy không thay đổi và không tự tạo tài khoản Player.
- `start-preview.ps1` khởi động lại/reuse riêng hai cổng này, không sửa config/database.local.php hoặc các database/dịch vụ khác. Thông số DB riêng nằm trong var/local-preview.json và truyền qua môi trường.
- MySQL được chạy với --console và redirect log để giữ tiến trình nền ổn định. Đã restart database bằng launcher thành công rồi kiểm tra lại HTTP/database.

Chạy lại kiểm thử trên các database `_test` riêng, không dùng database preview cho bài test có thay đổi dữ liệu:

| Kiểm tra | Kết quả |
|---|---|
| Regression nghiệp vụ HTTP | 253 PASS |
| Roster, Add/Edit, số áo unique | 43 PASS |
| Upload ảnh, quyền sở hữu, file sai, rollback file | 20 PASS |
| Browser trên chính preview: public/Admin/Player/desktop/mobile | 25 PASS |
| Reset và migration jersey, chạy migration lần hai | PASS |
| Rollback lỗi ở cầu thủ thứ 21 và chặn reset lại roster thật | 2 PASS |
| CLI installer | PASS |
| PHP lint | 40 files PASS |
| Restart preview giữ dữ liệu, không sample seeding | PASS |

Đã xem screenshot mobile account: form ảnh và mật khẩu hiển thị đầy đủ, không tràn ngang. Browser kiểm tra danh sách 21 cards, login Admin và Player, đủ 10 trang Admin, link cập nhật ảnh, Player bị chặn trang Admin và không lỗi JavaScript.

Database preview sau restart: 21 players, 21 Active, 21 unique normalized jerseys, 21 unique names, 0 jersey rỗng; 0 matches. Tuan Nguyen = 99, Steven Ha = 1. Admin và account an.tran tồn tại. Không có demo players/matches.

Logs mới: var/predeploy-workflow-results.txt, var/predeploy-roster-results.txt, var/predeploy-photo-results.txt, var/predeploy-reset-results.txt, var/predeploy-rollback-results.txt, var/predeploy-install-results.txt, var/local-preview-browser-results.txt, var/local-preview-verification.json. Screenshots: var/screenshots/local-preview-*.png.

Đã dừng PHP servers test 8769/8770; giữ PHP preview 8780 và MySQL local 3312 để người dùng xem. Không chỉnh sửa source ứng dụng trong lượt này; chỉ bổ sung launcher/provision local và test browser, cho phép TEST_DB_PORT trong các test CLI. ZIP/SQL bàn giao trước vẫn là bản ứng dụng đã kiểm thử. Bước tiếp theo: người dùng duyệt local trước khi deploy.

## 2026-09-30 — Khôi phục local preview
Người dùng báo không truy cập được. Xác minh cổng 8780 từ chối kết nối; đã chạy start-preview.ps1 để khởi động lại MySQL 3312 và PHP 8780. Trang Players trả HTTP 200. Thêm start-preview.cmd để người dùng nhấp đúp khởi động dịch vụ và mở trình duyệt. Không reset dữ liệu, không deploy GoDaddy.


## 2026-09-30 — Simplify match management and official venue

Completed work:
- Removed opponent logo upload from both Create/Edit Match and retired its upload processing. Public cards render opponent names without logos or crest placeholders.
- Added shared official venue configuration: Complexe sportif Marie-Victorin, 7000 Bd Maurice-Duplessis, Montréal, QC H1G 0A1. Google Maps directions URL is generated once from the exact name/address.
- Admin Create/Edit shows read-only venue text; no venue field is submitted or required. New matches store the official venue name. Editing preserves existing location and opponent_logo values and ignores forged location input.
- Home always shows a bilingual Match Venue card, including when there are no matches. Next/last match cards and Match Details show clickable venue name, full address and Get Directions. Calendar and Admin attendance/statistics headings use the same official venue name.
- Retained existing visual style; responsive venue card, wrapping addresses and minimum 44px directions target. No new dependencies.

Files created: config/match-venue.php; tests/prepare-venue.php; tests/match-venue-browser.cjs.
Files modified: app/functions.php; app/actions.php; app/views/admin-match-edit.php; app/views/components.php; app/views/home.php; app/views/matches.php; app/views/admin-match-data.php; public/assets/app.css; tests/workflows.php; docs/CODEX-PROGRESS.md.

Database changes/migrations: NONE to application databases. No columns dropped, no existing matches rewritten, no logo files deleted. Players, attendance, confirmations, goals, assists, results and statistics retain existing schema and behavior. Verification used NEW isolated vmu_venue_20260930_test on local port 3312; the preview roster database and hosted database were not modified. Test fixtures/users/matches exist only in that isolated database.

Build/test results:
- PHP lint: config/match-venue.php and all 23 app PHP files PASS. No build step for this PHP app.
- Extended HTTP workflow regression: 269 checks PASS. Includes create/save without location/logo, Home/detail venue and safe links, edit preserving legacy location/logo, suppression of legacy logo/placeholder, legacy match pages, confirmations, goal/assist validation, team/player aggregates, account permissions and existing workflows.
- Existing local preview browser suite: 25 checks PASS.
- Dedicated venue browser suite: 42 checks PASS. Created a match through Admin without venue/logo and verified it on Home. Home, Create Match and Match Details at widths 1440, 768, 390, 320 have no horizontal overflow. Directions href resolves to exact configured destination, with target=_blank and rel=noopener noreferrer.
- Visual review: inspected 390px Home screenshot; venue card/address/button and Next Match fit the existing layout.
- Logs: var/venue-workflow-results.txt, var/venue-browser-results.txt. Screenshots: var/screenshots/venue-*.png.

Remaining limitations: did not navigate the external Google Maps service to verify its live geocoding or route selection; verified exact destination and link attributes locally. No hosted deployment performed. Existing ZIP release bundles were not regenerated.
Next recommended steps: review local preview http://127.0.0.1:8780/, click Get Directions on a device to confirm routing, then deploy the changed source/assets plus config/match-venue.php together using the existing deployment process. No database migration needed.

## 2026-09-30 — Gói deploy đầy đủ
Đã tạo VMU-GoDaddy-2026-09-30.zip gồm website.zip dựng lại từ source hiện hành, database/install.sql, database/verify.sql, mẫu database.local.php.example, PRIVATE/admin-credentials.txt, HUONG-DAN-DEPLOY.md và SHA256SUMS.txt. Website ZIP không chứa config local, SQL, mật khẩu, test/log; có đủ .htaccess. SQL đối chiếu khớp schema hiện hành và 21 cầu thủ, hash Admin khớp credentials, không account an.tran, không DROP/TRUNCATE. PHP packaged lint PASS. Hướng dẫn từng bước cPanel đã ghi tại docs/HUONG-DAN-DEPLOY-GODADDY.md. Database này là bộ cài sạch, không export account/dữ liệu thử local. Chưa upload hoặc deploy GoDaddy.


## 2026-10-01 — Sửa thiếu config/match-venue.php trên GoDaddy
Log hosting báo require_once thất bại trong app/functions.php dòng 2. Xác nhận source local và functions.php trong website.zip cũ đều yêu cầu file venue nhưng gói đóng trước chỉ sao chép config/database.php. Đã tạo VMU-fix-match-venue-2026-10-01.zip chỉ chứa config/match-venue.php; giải nén vào /home/xxkttpus7wla/public_html/vmu/ để sửa. Đã bổ sung file vào gói đầy đủ VMU-GoDaddy-2026-10-01.zip, cập nhật checksum và hướng dẫn. Không đổi app code, database, Admin hoặc config/database.local.php. Test mới tests/deployment-package.php thực sự require packaged functions.php để phát hiện thiếu dependency; PASS. PHP lint 26 packaged files PASS. Chưa upload file sửa lên hosting; người dùng cần upload hotfix, không import lại SQL.


## 2026-10-01 — Tạo tài khoản cầu thủ còn thiếu

Theo yêu cầu: username tên viết thường, khoảng trắng chuyển thành dấu chấm (An Tran → an.tran); mật khẩu chung do người dùng chỉ định, lưu bcrypt trong SQL.

- File để chạy trong phpMyAdmin: database/create-player-accounts.sql. Generator: scripts/generate-player-accounts-sql.php.
- Chỉ INSERT tài khoản PLAYER chưa có liên kết users.player_id. Không UPDATE tài khoản/password/Admin hiện có, không xóa dữ liệu.
- Bỏ qua username đã có, tên chuẩn hóa bị trùng, tên không thuộc định dạng username hỗ trợ hoặc quá dài. SELECT cuối file liệt kê tài khoản và trường hợp bị bỏ qua; trả số accounts_created.
- Chuẩn hóa khoảng trắng liên tiếp thành một dấu chấm; trạng thái account theo player Active/Inactive.
- Một INSERT atomic trong transaction; UNIQUE database vẫn bảo vệ request cạnh tranh. Chạy lại không sửa tài khoản cũ.
- Kiểm thử tests/player-account-import.php trên database test mới: PASS tạo 19 account còn thiếu khi có 1 existing player account và 1 collision Admin; PASS giữ nguyên toàn bộ hai account/password cũ; PASS password_verify cho account mới; PASS giữ Inactive; PASS chạy lại không đổi; PASS tên trùng/không hợp lệ bị bỏ qua và nhiều khoảng trắng thành new.player.
- Chưa chạy trên GoDaddy hoặc database local-preview; người dùng import file SQL vào database CLB đã có players/users. Không chạy lại install.sql.

## 2026-10-17 — GitHub và tự deploy GoDaddy
Khởi tạo Git/main cho repository hoangvu1104/VietMontrealUnited. Thêm GitHub Actions push main/workflow_dispatch và SFTP script/manifest theo dự án Phở Mivy, điều chỉnh thành một root VMU. Deploy yêu cầu production secrets và GODADDY_DEPLOY_ENABLED=true. Bỏ mật khẩu database mặc định khỏi cấu hình nguồn; database.local.php vẫn bị loại trừ. Không thay đổi database hoặc dữ liệu hosting. Loại release ZIP, var, credentials, SQL tài khoản cùng generator/test chứa mật khẩu khỏi Git.
Verification: PHP lint app/config/public PASS; SFTP dry-run PASS 34 file. Chưa xác minh secrets hoặc chạy deploy thật.

## 2026-10-17 — Bật GitHub Actions explicit FTPS
Theo tài khoản FTP được người dùng cung cấp, chuyển workflow từ SSH sang explicit FTPS cổng 21. tools/deploy-ftps.py dùng Python standard library, xác minh chứng chỉ TLS, upload allowlist 34 file và kiểm tra thư mục/cấu hình production trước khi ghi. GitHub production secrets đã cấu hình, GODADDY_DEPLOY_ENABLED=true. Host ftp.vietcanadianlive.com không có DNS; xác minh hostname GoDaddy qua redirect cPanel: p3plzcpnl503791.prod.phx3.secureserver.net. Login TLS và liệt kê root / thành công, có app/config/public/index.php. Không có mật khẩu trong commit. Dry-run 34 files PASS. Chưa chạy import/migration database.

## 2026-11-07 — Upload và xem video highlight theo trận

- Mục tiêu và trạng thái: hoàn tất mã nguồn và kiểm thử local. Admin tải từng clip MP4 sau khi lưu trận ở trạng thái Completed. Mỗi trận hỗ trợ nhiều clip, khách phát video trong trang chi tiết trận.
- Luồng xử lý: POST qua CSRF và quyền Admin. Kiểm tra `matches.id` và `matches.status` bằng truy vấn có tham số, khóa hàng trong lúc công bố clip. Giới hạn 50 MB/clip và kiểm tra đuôi tệp, MIME phía máy chủ. Tệp có tên sinh tự động, lưu trong `public/uploads/highlights/<match_id>/`; xóa trận sẽ dọn các clip của trận đó. Dùng schema hiện có.
- Tệp thay đổi: `app/actions.php`, `app/functions.php`, `app/views/admin-match-edit.php`, `app/views/match.php`, `public/index.php`, `public/uploads/.htaccess`, `README.md` và checkpoint này. Các thay đổi local có sẵn trong `app/views/layout.php` và `public/assets/club-theme.css` nằm ngoài commit.
- Kiểm thử: 43 PHP lint PASS, 269 regression HTTP PASS trên MariaDB 10.4 với database test riêng, 17 kiểm tra upload/hiển thị/phát/xóa bằng Edge PASS, 3 kiểm tra giới hạn upload PASS, kiểm tra runtime bộ tệp theo manifest và FTPS dry-run 34 tệp PASS. PHP không có bước biên dịch Release. Log local nằm trong `var/highlight-verification/`.
- Chưa kiểm tra quyền ghi và giới hạn PHP trên GoDaddy. PHP local dùng cấu hình riêng trong lúc test. Xem README để cấu hình máy chủ cho clip 50 MB.
- Git: `main` và GitHub `main` cùng ở `634e48e` trước phase. Commit của checkpoint này dùng `[skip ci]` để tách push mã nguồn khỏi deploy GoDaddy. Sau khi người dùng duyệt triển khai, kiểm tra giới hạn PHP và quyền ghi thư mục uploads, chạy workflow deploy thủ công rồi thử một clip trên website.

## 2026-11-07 — Deploy highlight lên GoDaddy

- Mục tiêu: triển khai đúng commit `799014e`, xác minh giới hạn tải lên, quyền ghi và phát video với khách.
- GitHub Actions `workflow_dispatch` run `42393833212` hoàn tất thành công trên `main` cho SHA `799014e2dbab97a6286b6c1a982fdf87378a78eb`. PHP lint, kiểm tra allowlist và upload FTPS đều PASS.
- Production smoke: Match Centre và chi tiết trận Completed trả HTTP 200, hiển thị mục highlight mới. Sáu tệp PHP và cấu hình liên quan trùng từng byte với commit qua FTPS.
- Người dùng đăng nhập Admin trong Edge kiểm thử. Trận Completed tạm dùng MP4 tổng hợp 6.795 byte. Upload trả HTTP 302, PHP ghi được vào `public/uploads/highlights/`, khách không đăng nhập nhận `video/mp4` và HTTP 206 cho yêu cầu đọc theo byte. Edge giải mã và thời gian phát tăng. Sau khi xóa trận tạm, cả trang trận lẫn URL clip trả HTTP 404.
- Giới hạn hiệu dụng: MP4 50 MiB trả HTTP 413. PHP ini tại root ứng dụng và `public/` không đọc được qua FTPS, hai tệp `.htaccess` không khai báo giới hạn và log kiểm tra không có chẩn đoán tương ứng. Thử chỉ header cho request lớn nhận HTTP 100, chưa phân biệt được giới hạn PHP và lớp hosting xử lý request. Giá trị `upload_max_filesize` và `post_max_size` chính xác chưa xác nhận. Cấu hình hosting được giữ nguyên trong lượt kiểm tra.
- Tệp Git của phase: chỉ checkpoint này. Commit tài liệu dùng `[skip ci]`. Hai thay đổi local có sẵn ở `app/views/layout.php` và `public/assets/club-theme.css` nằm ngoài phase. Không có bước build Release cho PHP. Không chạy lại bộ hồi quy local trong phase triển khai. Workflow lint, kiểm tra allowlist, deploy và smoke thực tế đã chạy.
- Bước kế tiếp nếu cần tải đủ 50 MiB: đọc giá trị PHP hiệu dụng và giới hạn request trên cPanel, xác định nguồn HTTP 413, sau đó thực hiện cấu hình trong phạm vi được duyệt và thử lại.

## 2026-11-07 — Quản lý từng video highlight và mô tả

- Hoàn tất: trong Edit match, Admin xem trước clip đã tải, nhập mô tả khi upload, sửa hoặc xóa nội dung mô tả, và xác nhận xóa riêng clip. Khách thấy mô tả dưới clip, giữ xuống dòng và hiển thị văn bản đã escape. Mô tả tùy chọn tối đa 500 ký tự.
- `upload-highlight`, `update-highlight` và `delete-highlight` dùng quyền Admin, CSRF và khóa hàng `matches` theo ID. Tên MP4 được kiểm tra và giới hạn trong thư mục của đúng trận. Mô tả lưu cạnh MP4 bằng tệp `.description` và đổi tên sau khi ghi đủ; Apache chặn truy cập trực tiếp. Clip cũ chưa có mô tả vẫn xem và quản lý được. Xóa một clip hoặc xóa cả trận dọn mô tả tương ứng. Dùng schema database hiện tại.
- Tệp thay đổi: `app/actions.php`, `app/functions.php`, `app/views/admin-match-edit.php`, `app/views/match.php`, `public/uploads/.htaccess`, `README.md`, checkpoint này. Hai thay đổi có sẵn trong `app/views/layout.php` và `public/assets/club-theme.css` nằm ngoài phase.
- Kết quả: 43 PHP lint PASS, 269 HTTP regression PASS trên database MariaDB test riêng, 30 kiểm tra quản lý trên Edge PASS, Apache local trả 403 cho tệp mô tả và 206 cho MP4, package check và FTPS dry-run 34 tệp PASS. PHP không có bước biên dịch Release. Log test nằm trong `var/highlight-management-test/`.
- Git: trước phase `main` và `origin/main` cùng ở `86b74bb`. Commit tính năng dùng `[skip ci]` để tách push khỏi triển khai. GoDaddy vẫn chạy phiên bản `799014e`. Bước kế tiếp sau khi được duyệt là deploy workflow thủ công rồi thử sửa mô tả và xóa một clip mẫu trên hosting.

## 2026-11-07 — Ẩn Match squad khi trận đã hoàn thành

- Hoàn tất: trang chi tiết chỉ tải và hiển thị Match squad cùng bốn nhóm xác nhận khi trạng thái khác `Completed`. Trận `Completed` tiếp tục hiển thị tỉ số và mục highlight. Thay đổi ở `app/views/match.php` và checkpoint này. Không có migration.
- Kiểm thử trên bản sao PHP/MariaDB độc lập: 269 hồi quy HTTP PASS. Bốn ca HTTP riêng xác minh Match squad và bốn nhóm ẩn ở Completed, hiện ở Upcoming, Postponed và Cancelled. Mục highlight vẫn hiện ở Completed. 43 tệp PHP lint PASS, FTPS dry-run 34 tệp PASS. PHP không có bước biên dịch Release.
- Git trước phase: `main` và `origin/main` ở `83c0a29`. Commit dùng `[skip ci]`. Checkpoint deploy highlight đang chờ kiểm thử Admin cùng các thay đổi có sẵn trong `app/views/layout.php` và `public/assets/club-theme.css` nằm ngoài commit này.
- Tiếp theo nếu được duyệt: deploy commit này qua workflow GoDaddy, kiểm tra trang Completed và một trận Upcoming trên hosting nếu có.

## 2026-11-07 — Triển khai ẩn Match squad lên GoDaddy

- Đã triển khai commit `c85674882317d62d3b39e8856f3a71bf06901f91` qua GitHub Actions run `42418461889`. PHP lint, kiểm tra allowlist và upload FTPS đều PASS. Tệp `app/views/match.php` trên hosting khớp từng byte với commit.
- Smoke test công khai trên cả hai trận Completed trả HTTP 200. Trận ID 2 hiển thị tỉ số 3–6 và ba clip. Các URL MP4 trả HTTP 206 với kiểu `video/mp4` khi kiểm tra range. Trận ID 1 hiển thị tỉ số 0–6 và mục highlight ở trạng thái chưa có clip. Cả hai trang đều ẩn Match squad và bốn nhóm xác nhận.
- Chỉ checkpoint này thay đổi trong phase. Git main trước phase ở `c856748`. Commit tài liệu dùng `[skip ci]`. Checkpoint kiểm thử Admin của phase trước và các thay đổi local trong layout, CSS nằm ngoài commit tài liệu.
- Đã hoàn tất kiểm tra được yêu cầu. Không có bước tiếp theo cần thiết cho thay đổi hiển thị này.


## 2026-12-02 — Giờ mặc định 09:30 và lưu toàn bộ thống kê

- Mục tiêu/phase: hoàn tất đúng hai yêu cầu; không thay schema, dữ liệu production hoặc triển khai hosting.
- Tạo trận mặc định 09:30 (America/Toronto); sửa trận giữ giờ đã lưu và vẫn cho phép chọn giờ khác. Tệp: app/views/admin-match-edit.php.
- Admin Stats có Lưu toàn bộ trên/dưới danh sách, giữ Save từng dòng. POST stats-all qua CSRF và require_admin; kiểm tra match Completed, player tồn tại, goals/assists nguyên 0–999. Khóa matches trong transaction, upsert player_match_stats theo match_id/player_id và ghi updated_by; rollback toàn bộ nếu một hàng lỗi. Attendance và tự khai thống kê của Player giữ luồng cũ. Tệp: app/actions.php, app/views/admin-match-data.php.
- Kiểm chứng: 35 PHP lint PASS; 293 HTTP regression checks PASS (tests/workflows.php), gồm lưu nhiều cầu thủ, quyền/CSRF, số không hợp lệ, rollback khi player không tồn tại, Save một hàng, chặn trận chưa Completed. Edge headless PASS giờ mặc định, lưu nhiều hàng và Save một hàng; ảnh desktop/mobile ở var/match-default-bulk-test/. Database riêng vmu_bulk_test trên MariaDB port 3318; bản sao runtime riêng port 8798. Không sử dụng database thật. git diff --check PASS.
- Build Release: NOT_APPLICABLE (PHP không có bước compile). Unit suite độc lập: NOT_RUN (không có cấu hình suite); regression/integration HTTP và smoke Edge đã thực thi. Chưa kiểm tra trên hosting. Bootstrap MariaDB tạo data thành công, đăng ký Windows service thất bại do quyền; test chạy process riêng, không tạo service.
- Git trước phase: main và remote main cùng c285ee1. Stage đúng ba tệp app, tests/workflows.php và phần checkpoint mới; giữ nguyên thay đổi local có sẵn của layout, club-theme.css và checkpoint production smoke cũ. Commit dùng [skip ci] để không tự deploy.
- Unknown/blocker: không có blocker local; chưa xác minh production trong phase này.
- Hành động tiếp theo: sau khi người dùng duyệt deploy, triển khai commit mới và smoke test hai chức năng trên hosting. Không tự bắt đầu phase deploy.


## 2026-12-02 — Deploy 09:30 và lưu toàn bộ lên GoDaddy (đang xác minh Admin)

- Mục tiêu: deploy chính xác 0cdbcd36813888c89b1717d87948c8909076b01d và kiểm thử hai chức năng trên hosting.
- Hoàn tất: xác minh remote main tại đúng SHA trước dispatch; GitHub Actions workflow_dispatch run 47000207593, job 143890456375 completed/success. PHP lint, allowlist validation và FTPS upload 34 tệp PASS. Upload giữ cấu hình server và uploads. Không đổi source/schema trong phase này.
- Public smoke đã chạy: home, matches, statistics, login HTTP 200, không có Fatal error/Uncaught/Warning trong phản hồi.
- Admin smoke: PENDING; script chỉ đọc var/deploy-bulk-20261202/read-only-smoke.cjs chờ đăng nhập Admin trong Edge, process 1748. Lần mở trước đóng trước đăng nhập. Không có dữ liệu thử được tạo.
- Automatic approval review từ chối script tạo/xóa trận Completed tạm cùng thống kê vì yêu cầu deploy/kiểm tra chưa cho phép rõ thao tác production đó. Đã hỏi người dùng cho phép riêng; chưa thử chạy lại kịch bản ghi dữ liệu. Kiểm tra chỉ đọc tiếp tục độc lập.
- Build Release: NOT_APPLICABLE cho PHP. Regression/integration local không chạy lại vì chỉ deploy đúng commit đã qua 293 checks; hosting authenticated functionality PENDING. Không chạy SQL hoặc thay dữ liệu production.
- Git: chỉ bổ sung checkpoint này; các thay đổi local có sẵn ở layout, club-theme.css và checkpoint production cũ được giữ nguyên. Checkpoint deploy được commit/push riêng với [skip ci]; kiểm thử Admin chưa hoàn tất.
- Chính xác bước tiếp: người dùng đăng nhập Edge để xác minh mặc định 09:30 và nút Lưu toàn bộ. Chỉ thực thi tạo/lưu/xóa trận TEST nếu nhận cho phép cụ thể; ghi kết quả cuối cùng rồi commit/push checkpoint [skip ci].


## 2026-12-02 — Thiết kế Match Detail và Statistics dễ đọc, responsive

- Mục tiêu/phase: hoàn tất tăng chữ/nội dung Match Detail, đặc biệt Goals/Assists, và trang Statistics; không đổi nghiệp vụ, schema, data production hoặc deploy.
- Match Detail: vùng báo cáo rộng tối đa 1040px, tên đội 20–28px, tỉ số 44–64px, ngày/địa điểm 16–18px, metadata/inputs/buttons dễ đọc. Mobile đưa tỉ số lên trên hai đội, Goals/Assists thành một cột.
- components.php::match_card giữ match_stats() và dữ liệu cũ, đổi markup Goals/Assists thành hai section có danh sách; tên cầu thủ 18px, tổng 24px trong ô màu tương phản, tự xuống dòng tên dài. Component dùng chung nên Home Last Match cũng được cải thiện.
- Statistics: metrics lớn hơn; tên 18px, tổng 22–24px, nhấn Goals/Assists; giữ rankings() và các cột/sort hiện hành. Bổ sung liên kết sắp xếp dễ chạm >=44px. <=580px table thành thẻ từng cầu thủ với nhãn chỉ số, không cần kéo ngang. Header/caption/scope được giữ cho cấu trúc bảng.
- Tệp phase: app/views/components.php, app/views/match.php, app/views/statistics.php, public/assets/app.css, app/views/layout.php (chỉ đổi app.css cache version), docs/CODEX-PROGRESS.md. Không thêm dependency. Không stage thay đổi local có sẵn ở club-theme.css, theme cache v5 trong layout hoặc checkpoint production cũ.
- Verification: 35 PHP lint PASS; 293 regression/integration HTTP checks PASS trên bản sao runtime và database MariaDB vmu_readability_test riêng (3318, HTTP 8797). 79 Edge headless checks PASS ở 320/390/768/1024/1440px: Completed, Upcoming, Home, Statistics, font, sort, không tràn ngang trang, tên rất dài và tổng 999. Đã xem trực quan ảnh Match Detail desktop/mobile và Statistics mobile; ảnh/script/log tại var/readability-20261202/. Tăng tương phản metadata sau visual review và chạy lại 79 checks PASS. git diff --check PASS.
- Release build: NOT_APPLICABLE cho PHP. Unit suite độc lập: NOT_RUN vì không có cấu hình suite. Production smoke: NOT_RUN vì phase chỉ thay đổi source; không tự deploy. Không chạy lại dữ liệu production.
- Git trước phase: main/origin main 5ad9929. Stage riêng đúng phase và commit/push [skip ci]; giữ các thay đổi local đã có. Không có blocker local; kiểm tra Admin của deploy 0cdbcd3 vẫn là việc tồn đọng riêng, không được coi là PASS ở phase này.
- Chính xác bước tiếp: khi người dùng duyệt, deploy commit giao diện mới qua workflow GoDaddy và kiểm tra Match Detail/Statistics trên điện thoại và desktop. Không tự bắt đầu deploy.


## 2026-12-02 — Deploy và kiểm tra responsive Match Detail / Statistics

- Mục tiêu/phase: hoàn tất deploy đúng commit 9a157642d336a2e48b0f5bb3eb1288136fed9747 và xác minh responsive trên hosting, chỉ đọc dữ liệu.
- Deploy: remote main đúng SHA trước workflow_dispatch. GitHub Actions run 47001641749, job 143895613143 completed/success. Log checkout xác nhận SHA; PHP lint, deployment allowlist và upload FTPS PASS, 34 tệp. Cấu hình máy chủ/uploads được giữ nguyên. CSS tải qua HTTPS khớp từng byte với app.css của commit 9a15764.
- Production verification: 142 Edge headless checks PASS tại 320,390,768,1024,1440px trên Statistics và hai Match Detail công khai. HTTP 200, không có lỗi PHP/pageerror/HTTP 5xx, không tràn ngang trang. Xác minh tên cầu thủ >=18px, số Goals/Assists >=24px; một cột Goals/Assists trên mobile và hai cột trên desktop. Statistics thành thẻ <=580px, bảng trên kích thước lớn; bốn sort Matches/Goals/Assists/G+A giữ số hàng và có thứ tự giảm dần đúng.
- Visual review: đã xem ảnh hosting Match Detail 390px/1440px và Statistics cards 390px; chữ/số rõ, tên đội xuống dòng trong cột. Ảnh/script/results.json và smoke-final logs nằm trong var/deploy-responsive-20261202/.
- Hai lần chạy đầu phát hiện sai timing/assumption của script đo (CSS chưa tải xong sau sort, CSS Grid auto-fit chứa track 0px). Đã đợi networkidle và chỉ đếm track có chiều rộng >0; chạy lại toàn bộ PASS. Không sửa mã ứng dụng hoặc dữ liệu để xử lý hai kết quả này.
- Release build: NOT_APPLICABLE cho PHP. Workflow PHP lint đã thực thi PASS; local unit/regression không chạy lại vì chỉ deploy commit đã kiểm thử ở phase trước. Smoke responsive production đã chạy; không kiểm thử phát video hoặc các thao tác Admin ghi dữ liệu ngoài phạm vi.
- Tệp Git phase: chỉ docs/CODEX-PROGRESS.md; checkpoint commit/push [skip ci] để không deploy lại. Các thay đổi local có sẵn trong layout, club-theme.css và checkpoint production cũ được giữ ngoài commit.
- Blocker/remaining: không có blocker cho yêu cầu này. Không thay database/schema và không tạo/xóa/sửa dữ liệu production. Việc kiểm thử Admin của yêu cầu trước vẫn độc lập, không được đánh dấu PASS ở đây.
- Chính xác bước tiếp: phase này hoàn tất; không cần bước kỹ thuật bổ sung cho deploy/responsive đã yêu cầu.


## 2026-12-02 — Bỏ Matches trong Player statistics

- Mục tiêu/phase: hoàn tất bỏ chỉ số Matches ở bảng/thẻ và nút sắp xếp Player statistics theo ảnh người dùng; giữ Goals, Assists, G+A.
- Thay đổi: app/views/statistics.php loại played khỏi $columns. Cùng danh sách này điều khiển sort buttons, table header và các giá trị trong từng row/card. URL sort=played cũ dùng fallback Goals hiện có. Không thay rankings(), SQL, database hoặc tổng Matches played của đội ở metrics.
- Verification: php -l app/views/statistics.php PASS; 128 Edge/HTTP checks PASS trên database/bản sao test riêng tại 8797: 3 nút sort, 5 cột gồm #/Player/Goals/Assists/G+A, Matches vắng mặt, dữ liệu ba chỉ số của mọi cầu thủ khớp trước thay đổi, fallback URL cũ, không tràn ngang ở 320/390/768/1440px. Đã xem ảnh thẻ 390px. Script/ảnh: var/remove-player-matches-20261202/. git diff --check PASS.
- Release build NOT_APPLICABLE (PHP); unit suite độc lập NOT_RUN (không có cấu hình). Bộ hồi quy toàn ứng dụng không chạy lại cho thay đổi một danh sách hiển thị; regression/HTTP/browser tập trung nêu trên đã thực thi. Production smoke NOT_RUN, chưa deploy.
- Files phase: app/views/statistics.php và checkpoint này. Git trước phase main/origin main 7e25711; commit/push [skip ci]. Thay đổi local có sẵn của layout, club-theme.css và checkpoint cũ được giữ riêng.
- Không có blocker local; không xóa dữ liệu số trận và không sửa nghiệp vụ. Hành động tiếp: chỉ khi được duyệt, deploy commit này và kiểm tra Player statistics trên hosting.


## 2026-12-02 — Ẩn cầu thủ có cả Goals và Assists bằng 0

- Mục tiêu/phase: hoàn tất yêu cầu bổ sung trong lúc bỏ Matches. Player statistics chỉ hiển thị cầu thủ có goals > 0 hoặc assists > 0; loại khi cả hai bằng 0.
- Thay đổi app/views/statistics.php: lọc kết quả rankings($sort) vào $rankedPlayers, giữ thứ tự sort và đánh rank liên tục từ 1. Giữ cầu thủ chỉ ghi bàn hoặc chỉ kiến tạo; không sửa SQL, dữ liệu hoặc cách tính thống kê ở các trang khác.
- Verification: PHP lint PASS; 144 Edge/HTTP regression checks PASS tại 320/390/768/1440px trên site/database test riêng. Xác minh ẩn cả hai bằng 0, giữ goal-only/assist-only, giá trị ba chỉ số không đổi, rank liên tục, 3 sort/5 cột, fallback sort=played, không tràn ngang. Fixture assist-only chỉ ghi vào vmu_readability_test; không ghi production. Script/ảnh nằm var/remove-player-matches-20261202/filter-check.cjs và statistics-*.png. git diff --check PASS.
- Release build NOT_APPLICABLE (PHP), unit suite độc lập NOT_RUN (không cấu hình), không chạy lại toàn bộ regression app; regression tập trung đã thực thi. Production verification NOT_RUN vì chưa deploy.
- Files: app/views/statistics.php và checkpoint này. Git trước bổ sung: main/origin main 35ae7a7 (bỏ Matches). Commit/push bổ sung dùng [skip ci], giữ thay đổi local có sẵn riêng. Không có blocker local.
- Hành động tiếp theo: khi được duyệt, deploy commit mới nhất (gồm cả bỏ Matches và lọc cầu thủ 0/0), kiểm tra Player statistics trên hosting. Không tự deploy.


## 2026-12-02 — Deploy bỏ Matches và lọc Player statistics

- Mục tiêu/phase: hoàn tất deploy chính xác ccf078dd3ac6d9d8ec67b0977dac8452fefe2767 và kiểm tra Player statistics trên hosting bằng thao tác chỉ đọc.
- Deployment: xác minh remote main đúng SHA trước dispatch. GitHub Actions run 47006484216, job 143912894644 completed/success; log checkout xác nhận đúng SHA. PHP lint, allowlist validation, FTPS upload 34 tệp PASS; giữ config máy chủ/uploads.
- Production verification: 211 Edge/HTTP checks PASS ở 320/390/768/1440px. Bảng/thẻ không còn Matches, còn 3 sort và 5 cột (#, Player, Goals, Assists, G+A). Danh sách từ 24 còn 9 cầu thủ, ẩn đúng 15 người 0/0. Giữ cả 3 cầu thủ chỉ có Goals và 3 chỉ có Assists; ba chỉ số của tất cả 9 người khớp snapshot trước deploy. Thứ hạng 1..9 liên tục, ba sort giảm dần đúng, URL sort=played fallback Goals. Không tràn ngang, mobile dạng thẻ/desktop dạng bảng, HTTP 200 và không có lỗi PHP/JavaScript.
- Đã xem ảnh thực tế Statistics 390px và 1440px. Script, snapshot before.html, results.json, log và ảnh tại var/deploy-player-statistics-20261202/. Snapshot chỉ dùng local để đối chiếu, không commit dữ liệu cầu thủ.
- Release build NOT_APPLICABLE (PHP); workflow lint đã thực thi. Không chạy lại unit/regression toàn ứng dụng vì chỉ deploy commit đã kiểm thử; regression/smoke production tập trung đã thực thi. Không chạy SQL hoặc tạo/sửa/xóa dữ liệu production.
- Files phase: chỉ docs/CODEX-PROGRESS.md; commit/push [skip ci] không deploy lại. Giữ thay đổi local có sẵn ở layout, club-theme.css và checkpoint production cũ ngoài commit.
- Không có blocker/remaining trong yêu cầu này. Chính xác bước tiếp: phase hoàn tất, không cần bước kỹ thuật bổ sung cho Player statistics đã yêu cầu.
