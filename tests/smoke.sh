#!/usr/bin/env bash
# End-to-end smoke test: logs in as each role, loads every page, then exercises the main workflows
# and the security controls (CSRF, POST-only actions, login throttling, deactivated accounts).
# Needs: a running app + a database loaded with schema.sql and seed.sql.
#   BASE=http://localhost:8099 DB_CMD="mysql -uroot library_v2" tests/smoke.sh
set -u
BASE=${BASE:-http://localhost:8099}
DB_CMD=${DB_CMD:-mysql -uroot library_v2}
ROOT=$(cd "$(dirname "$0")/.." && pwd)
PASS=0; FAIL=0
ok()   { PASS=$((PASS+1)); echo "  ok   $1"; }
bad()  { FAIL=$((FAIL+1)); echo "  FAIL $1"; }
check(){ if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (expected '$3', got '$2')"; fi; }
sql()  { $DB_CMD -N -e "$1"; }
jar()  { echo "/tmp/smoke_$1.jar"; }
token(){ curl -s -b "$(jar $1)" -c "$(jar $1)" "$BASE/$2" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//'; }
login(){ rm -f "$(jar $1)"; local t; t=$(token $1 auth/login.php)
         curl -s -o /dev/null -w "%{redirect_url}" -b "$(jar $1)" -c "$(jar $1)" --data-urlencode "login=$2" --data-urlencode "password=$3" --data-urlencode "csrf_token=$t" "$BASE/auth/login.php"; }
post() { local who=$1 path=$2; shift 2; local t; t=$(token $who "${TOKEN_PAGE:-index.php}")
         curl -s -o /dev/null -w "%{http_code}" -b "$(jar $who)" -c "$(jar $who)" --data-urlencode "csrf_token=$t" "$@" "$BASE/$path"; }

echo "== login"
check "admin lands on admin dashboard"   "$(login admin admin 'Admin@12345')"        "$BASE/admin/dashboard.php"
check "student lands on student dashboard" "$(login riya riya 'Student@12345')"      "$BASE/student/dashboard.php"
login fac drsingh 'Student@12345' >/dev/null

echo "== every page loads without errors (admin, student, faculty)"
for who in admin riya fac; do
  for p in $(cd "$ROOT" && find . -name '*.php' ! -path './config/*' ! -path './includes/*' ! -path './auth/*' ! -path './tests/*' ! -name 'download.php' ! -path './ajax/*' | sed 's|^\./||' | sort); do
    body=$(curl -s -L -m 20 -b "$(jar $who)" -c "$(jar $who)" "$BASE/$p")
    if echo "$body" | grep -qiE "Fatal error|Warning:|Notice:|Deprecated:|SQLSTATE|Uncaught"; then bad "$who $p"; else PASS=$((PASS+1)); fi
  done
done
ok "all pages checked"

echo "== CSRF + POST-only"
TOKEN_PAGE=admin/books/index.php
code=$(curl -s -o /dev/null -w "%{http_code}" -b "$(jar admin)" -d "id=2" "$BASE/admin/books/delete.php"); check "POST without token is rejected (419)" "$code" "419"
before=$(sql "select count(*) from books"); curl -s -o /dev/null -b "$(jar admin)" "$BASE/admin/books/delete.php?id=2"
check "GET to a delete endpoint changes nothing" "$(sql 'select count(*) from books')" "$before"
code=$(curl -s -o /dev/null -w "%{http_code}" -b "$(jar admin)" -c "$(jar admin)" "$BASE/auth/logout.php"); curl -s -o /dev/null -b "$(jar admin)" "$BASE/admin/dashboard.php" -w "%{http_code}" | grep -q 200 && ok "GET logout does not log out" || bad "GET logout logged out"

echo "== copies + issue + return"
TOKEN_PAGE=admin/books/index.php
post admin admin/books/create.php --data-urlencode "title=Test Driven PHP" --data-urlencode "author=Tester" --data-urlencode "copies=2" --data-urlencode "category_id=1" --data-urlencode "language=English" --data-urlencode "format=print" >/dev/null
BID=$(sql "select id from books where title='Test Driven PHP'"); check "book created" "$([ -n "$BID" ] && echo yes)" "yes"
check "2 copies created with accession numbers" "$(sql "select count(*) from book_copies where book_id=$BID and accession_no like 'ACC-%'")" "2"
TOKEN_PAGE="admin/books/copies.php?book_id=$BID"
post admin admin/books/copies.php -d "action=add" -d "book_id=$BID" -d "count=3" -d "shelf_location=Z9" >/dev/null
check "3 more copies added via copies page" "$(sql "select count(*) from book_copies where book_id=$BID")" "5"
UID_=$(sql "select id from users where username='aman'"); CID=$(sql "select id from book_copies where book_id=$BID order by id limit 1")
TOKEN_PAGE=admin/issues/issue.php
post admin admin/issues/issue.php -d "user_id=$UID_" -d "copy_id=$CID" -d "issue_date=$(date +%F)" -d "due_date=$(date -d '+7 days' +%F)" >/dev/null
check "copy marked issued"            "$(sql "select status from book_copies where id=$CID")" "issued"
check "times_issued incremented"      "$(sql "select times_issued from books where id=$BID")" "1"
IID=$(sql "select id from issues where copy_id=$CID and status='issued'")
page=$(curl -s -b "$(jar admin)" "$BASE/admin/issues/index.php"); echo "$page" | grep -q "Mark Returned" && ok "Manage Issues lists the loan with a Return button" || bad "no return button"
sql "update issues set due_date = DATE_SUB(CURDATE(), INTERVAL 4 DAY) where id=$IID"
sql "update settings set fine_per_day = 5 where id=1"
TOKEN_PAGE=admin/issues/index.php
post admin admin/issues/return.php -d "id=$IID" >/dev/null
check "returned with fine 4 days x 5 = 20" "$(sql "select concat(status,' ',fine_amount) from issues where id=$IID")" "returned 20.00"
check "copy available again"          "$(sql "select status from book_copies where id=$CID")" "available"

echo "== borrowing limits per role"
sql "update settings set borrow_limit_student=2, borrow_limit_faculty=3 where id=1"
FID=$(sql "select id from users where username='drsingh'")
TOKEN_PAGE=admin/issues/issue.php
for i in 1 2 3 4; do C=$(sql "select id from book_copies where book_id=$BID and status='available' order by id limit 1"); [ -n "$C" ] && post admin admin/issues/issue.php -d "user_id=$FID" -d "copy_id=$C" -d "issue_date=$(date +%F)" -d "due_date=$(date -d '+7 days' +%F)" >/dev/null; done
check "faculty limited to 3 loans"    "$(sql "select count(*) from issues where user_id=$FID and status='issued'")" "3"
sql "update settings set borrow_limit_student=3, borrow_limit_faculty=5 where id=1"

echo "== copy safeguards"
TOKEN_PAGE="admin/books/copies.php?book_id=$BID"
LC=$(sql "select copy_id from issues where user_id=$FID and status='issued' limit 1")
post admin admin/books/copies.php -d "action=delete" -d "book_id=$BID" -d "copy_id=$LC" >/dev/null
check "cannot delete a copy that is on loan" "$(sql "select count(*) from book_copies where id=$LC")" "1"

echo "== user management"
TOKEN_PAGE=admin/users/create.php
post admin admin/users/create.php --data-urlencode "full_name=New Faculty" --data-urlencode "username=newfac" --data-urlencode "email=newfac@example.com" --data-urlencode "role=faculty" --data-urlencode "password=Strong@123" --data-urlencode "confirm_password=Strong@123" >/dev/null
check "faculty account created" "$(sql "select roles.name from users join roles on roles.id=users.role_id where username='newfac'")" "faculty"
check "new account can log in" "$(login nf newfac 'Strong@123')" "$BASE/admin/dashboard.php"
LIB=$(login lib librarian 'Admin@12345'); TOKEN_PAGE=admin/users/create.php
post lib admin/users/create.php --data-urlencode "full_name=Sneaky" --data-urlencode "username=sneaky" --data-urlencode "email=s@example.com" --data-urlencode "role=admin" --data-urlencode "password=Strong@123" --data-urlencode "confirm_password=Strong@123" >/dev/null
check "librarian cannot create an admin" "$(sql "select count(*) from users where username='sneaky'")" "0"
AID=$(sql "select id from users where username='aman'"); TOKEN_PAGE=admin/users/index.php
post admin admin/users/index.php -d "user_id=$AID" -d "active=0" >/dev/null
check "deactivated student cannot log in" "$(login am aman 'Student@12345')" ""
post admin admin/users/index.php -d "user_id=$AID" -d "active=1" >/dev/null
check "reactivated student can log in"    "$(login am aman 'Student@12345')" "$BASE/student/dashboard.php"

echo "== login throttling"
sql "delete from login_attempts"
for i in 1 2 3 4 5; do login th riya 'wrong-password' >/dev/null; done
check "6th attempt blocked even with the right password" "$(login th riya 'Student@12345')" ""
sql "delete from login_attempts"
check "login works again after lock expires" "$(login th riya 'Student@12345')" "$BASE/student/dashboard.php"

echo "== book requests (student asks, admin answers)"
TOKEN_PAGE=student/request-book.php
post riya student/request-book.php --data-urlencode "title=Operating System Concepts" --data-urlencode "author=Silberschatz" --data-urlencode "course=BCA" --data-urlencode "reason=Syllabus" >/dev/null
RID=$(sql "select id from book_requests where title='Operating System Concepts'"); check "student book request saved" "$([ -n "$RID" ] && echo yes)" "yes"
page=$(curl -s -b "$(jar admin)" "$BASE/admin/book-requests/index.php"); echo "$page" | grep -q "Operating System Concepts" && ok "admin sees the request on the Book Requests page" || bad "request not listed for admin"
TOKEN_PAGE=admin/book-requests/index.php
post admin admin/book-requests/index.php -d "id=$RID" -d "status=ordered" --data-urlencode "admin_note=Ordered, arrives next week" >/dev/null
check "admin can mark it ordered" "$(sql "select status from book_requests where id=$RID")" "ordered"
curl -s -b "$(jar riya)" "$BASE/student/request-book.php" | grep -q "arrives next week" && ok "student sees the admin note" || bad "student does not see the note"

echo "== downloads need a login"
code=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/download.php?id=1"); check "anonymous download redirected to login" "$code" "302"

echo "== chatbot AJAX needs the CSRF token"
code=$(curl -s -o /dev/null -w "%{http_code}" -b "$(jar riya)" -d "message=hello&mode=offline" "$BASE/ajax/chatbot.php"); check "chatbot without token rejected" "$code" "419"
t=$(token riya student/dashboard.php); body=$(curl -s -b "$(jar riya)" --data-urlencode "message=how do i pay fines" -d "mode=offline" --data-urlencode "csrf_token=$t" "$BASE/ajax/chatbot.php")
echo "$body" | grep -q '"ok":true' && ok "chatbot works with token" || bad "chatbot with token: $body"

echo; echo "passed: $PASS   failed: $FAIL"; [ "$FAIL" -eq 0 ]
