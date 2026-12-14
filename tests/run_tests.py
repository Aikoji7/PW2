"""End-to-end tests. Needs: freshly imported schema + seed, and the app running.

    php -S localhost:8000 -t public
    python tests/run_tests.py
"""
import http.cookiejar
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
import uuid

BASE = sys.argv[1] if len(sys.argv) > 1 else "http://localhost:8000"
results = []


class Browser:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))

    def request(self, path, data=None, headers=None):
        if isinstance(data, dict):
            data = urllib.parse.urlencode(data).encode()
        try:
            r = self.opener.open(urllib.request.Request(f"{BASE}/{path}", data, headers or {}))
        except urllib.error.HTTPError as error:
            r = error
        return r.status, r.read().decode(), r.url

    def token(self, path):
        return re.search(r'name="csrf" value="([0-9a-f]+)"', self.request(path)[1]).group(1)

    def post(self, path, data, form_page=None):
        return self.request(path, {**data, "csrf": self.token(form_page or path)})

    def login(self, email, password="Demo1234!"):
        return self.post("login.php", {"email": email, "password": password})

    def upload(self, content, name="orders.csv"):
        boundary = uuid.uuid4().hex
        body = (f'--{boundary}\r\nContent-Disposition: form-data; name="csrf"\r\n\r\n{self.token("import.php")}\r\n'
                f'--{boundary}\r\nContent-Disposition: form-data; name="csv"; filename="{name}"\r\n'
                f'Content-Type: text/csv\r\n\r\n{content}\r\n--{boundary}--\r\n').encode()
        return self.request("import.php", body, {"Content-Type": f"multipart/form-data; boundary={boundary}"})


def check(name, passed):
    results.append(passed)
    print(("PASS " if passed else "FAIL ") + name)


order = {"platform_id": "1", "delivered_at": "2026-01-05T12:00", "duration_min": "30", "distance_km": "2.5",
         "area": "Testville", "base_pay": "10.00", "bonus": "1.50", "tip": "0.50"}
week = "period=week&date=2026-01-05"

guest = Browser()
for page in ["orders.php", "costs.php", "earnings.php", "profit.php", "couriers.php", "export.php"]:
    check(f"guest is sent to login from {page}", guest.request(page)[2].endswith("login.php"))
check("wrong password is rejected", "Wrong e-mail or password" in guest.login("anna@example.com", "nope")[1])
check("SQL injection in login is rejected", "Wrong e-mail or password" in guest.login("' OR 1=1 -- ", "x")[1])

anna, ben, boss = Browser(), Browser(), Browser()
anna.request("login.php")
before = [c.value for c in anna.jar if c.name == "PHPSESSID"]
check("courier can log in", "You are logged in" in anna.login("anna@example.com")[1])
check("session id changes at login", before != [c.value for c in anna.jar if c.name == "PHPSESSID"])
ben.login("ben@example.com")
boss.login("manager@example.com")

check("order is created", "Order added" in anna.post("order_form.php", order)[1])
listing = anna.request("orders.php?area=Testville&platform=1&from=2026-01-05&to=2026-01-05")[1]
check("combined search finds it", "1 orders" in listing)
check("search with other platform excludes it", "No orders match" in anna.request("orders.php?area=Testville&platform=2")[1])
oid = re.search(r"order_view\.php\?id=(\d+)", listing).group(1)
check("detail view shows total", "€12.00" in anna.request(f"order_view.php?id={oid}")[1])

check("cost is created", "Cost added" in anna.post(
    "costs.php", {"category_id": "1", "spent_on": "2026-01-06", "amount": "5", "note": "Testcost"})[1])
profit = anna.request(f"profit.php?{week}")[1]
check("profit = 12.00 - 5.00", "€12.00" in profit and "€7.00" in profit)
check("income per hour = 24.00", "€24.00" in anna.request(f"earnings.php?{week}")[1])

check("other courier cannot view order", ben.request(f"order_view.php?id={oid}")[0] == 404)
check("other courier cannot edit order", ben.request(f"order_form.php?id={oid}")[0] == 404)
check("other courier cannot delete order", ben.request(f"order_delete.php?id={oid}")[0] == 404)
check("?courier= is ignored for couriers", "Testville" not in ben.request("orders.php?courier=2")[1])
check("export contains only own orders", "Anna Demo" not in ben.request("export.php?courier=2")[1])
check("courier cannot open manager page", ben.request("couriers.php")[0] == 403)
check("manager cannot create orders", boss.request("order_form.php")[0] == 403)
check("manager sees courier's order", "Testville" in boss.request("orders.php?area=Testville")[1])

check("POST without CSRF token is refused", anna.request(f"order_delete.php?id={oid}", {})[0] == 400)
check("GET does not delete", anna.request(f"order_delete.php?id={oid}")[0] == 200
      and anna.request(f"order_view.php?id={oid}")[0] == 200)

for field, bad in [("duration_min", "0"), ("base_pay", "-1"), ("base_pay", "abc"), ("area", ""),
                   ("area", "x" * 61), ("platform_id", "99"), ("delivered_at", "2026-02-31T10:00")]:
    page = anna.post("order_form.php", {**order, field: bad})[1]
    check(f"invalid {field}={bad[:20]!r} is rejected", "Please fix" in page)

anna.post(f"order_form.php?id={oid}", {**order, "area": "<script>alert(1)</script>"})
page = anna.request(f"order_view.php?id={oid}")[1]
check("order is updated and script is escaped", "&lt;script&gt;" in page and "<script>alert" not in page)

header = "platform,delivered_at,duration_min,distance_km,area,base_pay,bonus,tip\n"
good = "Bolt,2026-01-07 10:00,20,1.0,CsvTown,3,0,0\n"
check("bad CSV row imports nothing", "Nothing was imported" in anna.upload(header + good + "Bolt,bad,1,1,a,1,0,0")[1]
      and "No orders match" in anna.request("orders.php?area=CsvTown")[1])
check("non-CSV file name is rejected", "Nothing was imported" in anna.upload(header + good, "x.php")[1])
check("good CSV is imported", "1 orders imported" in anna.upload(header + good)[1])

check("order is deleted", "Order deleted" in anna.post(f"order_delete.php?id={oid}", {})[1])
check("deleted order gives 404", anna.request(f"order_view.php?id={oid}")[0] == 404)

anna.post("preferences.php", {"period": "month"}, "earnings.php")
check("cookie remembers month view", "2026-01-31" in anna.request("earnings.php?date=2026-01-05")[1])

check("category in use cannot be deleted", "Not deleted" in boss.post(
    "categories.php", {"action": "delete", "category": "1"})[1])
check("category is created", "Category saved" in boss.post("categories.php", {"name": "Testcat"})[1])

new = Browser()
check("registration works", "account is ready" in new.post(
    "register.php", {"name": "New Person", "email": "new@example.com", "password": "Longpass1", "role": "manager"})[1])
check("registration cannot grant manager role", new.request("couriers.php")[0] == 403)
check("duplicate e-mail is rejected", "already registered" in Browser().post(
    "register.php", {"name": "Again", "email": "new@example.com", "password": "Longpass1"})[1])

nid = re.findall(r"New Person.*?courier_edit\.php\?id=(\d+)", boss.request("couriers.php")[1], re.S)[0]
boss.post(f"courier_edit.php?id={nid}", {"name": "New Person", "is_active": "0"})
check("deactivated courier is logged out", new.request("orders.php")[2].endswith("login.php"))
check("manager deletes courier", "Courier deleted" in boss.post(f"courier_delete.php?id={nid}", {})[1])

anna.post("logout.php", {}, "index.php")
check("logout ends the session", anna.request("orders.php")[2].endswith("login.php"))

print(f"\n{sum(results)}/{len(results)} passed")
sys.exit(0 if all(results) else 1)
