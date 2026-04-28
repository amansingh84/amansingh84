<?php

declare(strict_types=1);

require __DIR__.'/../bootstrap/init.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

if ($path === '/login' && $method === 'GET') {
    if (auth_user()) { redirect('/'); }
    echo '<h2>Login</h2>';
    if ($m = flash()) { echo '<p style="color:green">'.h($m).'</p>'; }
    echo '<form method="post" action="/login"><input name="email" placeholder="Email" required><input name="password" type="password" placeholder="Password" required><button>Login</button></form>';
    exit;
}

if ($path === '/login' && $method === 'POST') {
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([trim($_POST['email'] ?? '')]);
    $user = $stmt->fetch();
    if (! $user || ! password_verify($_POST['password'] ?? '', $user['password']) || (int) $user['is_active'] !== 1) {
        flash('Invalid credentials or inactive user.');
        redirect('/login');
    }
    $_SESSION['user_id'] = $user['id'];
    redirect('/');
}

if ($path === '/logout' && $method === 'POST') {
    session_destroy();
    session_start();
    flash('Logged out.');
    redirect('/login');
}

$user = require_login();

if ($path === '/') {
    $isSuper = $user['role_name'] === 'super_admin';
    $outletFilter = $isSuper ? null : (int) $user['outlet_id'];
    $db = db();
    $totalOutlets = (int) $db->query('SELECT COUNT(*) FROM outlets')->fetchColumn();
    $totalProducts = (int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $stockSql = 'SELECT COALESCE(SUM(quantity),0) FROM inventory_stocks'.($outletFilter ? ' WHERE outlet_id = '.$outletFilter : '');
    $stockUnits = (int) $db->query($stockSql)->fetchColumn();
    $todaySql = 'SELECT COALESCE(SUM(total),0) FROM sales WHERE date(sale_date)=date("now")'.($outletFilter ? ' AND outlet_id='.$outletFilter : '');
    $todaySales = (float) $db->query($todaySql)->fetchColumn();
    $monthSales = (float) $db->query('SELECT COALESCE(SUM(total),0) FROM sales WHERE strftime("%Y-%m", sale_date)=strftime("%Y-%m","now")'.($outletFilter ? ' AND outlet_id='.$outletFilter : ''))->fetchColumn();
    $lowStock = (int) $db->query('SELECT COUNT(*) FROM inventory_stocks i JOIN product_variants v ON v.id=i.product_variant_id WHERE i.quantity<=v.low_stock_threshold'.($outletFilter ? ' AND i.outlet_id='.$outletFilter : ''))->fetchColumn();
    $recent = $db->query('SELECT id,invoice_number,total,sale_date FROM sales '.($outletFilter ? 'WHERE outlet_id='.$outletFilter : '').' ORDER BY id DESC LIMIT 8')->fetchAll();

    echo '<h2>Dashboard ('.h($user['role_name']).')</h2>';
    echo '<a href="/inventory">Inventory</a> | <a href="/sales">Sales</a> | <a href="/stock-transfers">Transfers</a> | <a href="/reports">Reports</a>';
    if ($user['role_name']==='super_admin') echo ' | <a href="/users">Users</a>';
    echo '<form method="post" action="/logout" style="display:inline"><button>Logout</button></form>';
    echo '<ul><li>Total outlets: '.$totalOutlets.'</li><li>Total products: '.$totalProducts.'</li><li>Stock units: '.$stockUnits.'</li><li>Today sales: '.number_format($todaySales,2).'</li><li>Monthly sales: '.number_format($monthSales,2).'</li><li>Low stock rows: '.$lowStock.'</li></ul>';
    echo '<h3>Recent Sales</h3><table border="1" cellpadding="5"><tr><th>Invoice</th><th>Date</th><th>Total</th><th>Invoice</th></tr>';
    foreach ($recent as $r) echo '<tr><td>'.h($r['invoice_number']).'</td><td>'.h($r['sale_date']).'</td><td>'.$r['total'].'</td><td><a href="/sales/invoice?sale_id='.(int)$r['id'].'">Print</a></td></tr>';
    echo '</table>';
    exit;
}

if ($path === '/users') {
    require_role(['super_admin']);
    if ($method === 'POST') {
        if (isset($_POST['toggle_user_id'])) {
            db()->prepare('UPDATE users SET is_active = CASE WHEN is_active=1 THEN 0 ELSE 1 END WHERE id=?')->execute([(int)$_POST['toggle_user_id']]);
        } else {
            $role = $_POST['role_name'];
            $roleId = (int) db()->query("SELECT id FROM roles WHERE name='".$role."'")->fetchColumn();
            $outletId = in_array($role, ['outlet_manager','staff'], true) ? (int)$_POST['outlet_id'] : null;
            db()->prepare('INSERT INTO users(name,email,password,role_id,outlet_id,is_active,created_at,updated_at) VALUES(?,?,?,?,?,1,datetime("now"),datetime("now"))')
                ->execute([trim($_POST['name']), trim($_POST['email']), password_hash($_POST['password'], PASSWORD_BCRYPT), $roleId, $outletId]);
        }
        redirect('/users');
    }
    $users = db()->query('SELECT u.*, r.name role_name, o.name outlet_name FROM users u JOIN roles r ON r.id=u.role_id LEFT JOIN outlets o ON o.id=u.outlet_id ORDER BY u.id DESC')->fetchAll();
    $outlets = db()->query('SELECT * FROM outlets ORDER BY name')->fetchAll();
    echo '<h2>User Management</h2><a href="/">Back</a>';
    echo '<form method="post"><input name="name" placeholder="Name" required><input name="email" placeholder="Email" required><input type="password" name="password" placeholder="Password" required><select name="role_name"><option value="super_admin">super_admin</option><option value="outlet_manager">outlet_manager</option><option value="staff">staff</option></select><select name="outlet_id"><option value="">No outlet</option>';
    foreach($outlets as $o) echo '<option value="'.$o['id'].'">'.h($o['name']).'</option>';
    echo '</select><button>Create</button></form>';
    echo '<table border="1" cellpadding="4"><tr><th>Name</th><th>Email</th><th>Role</th><th>Outlet</th><th>Active</th><th>Action</th></tr>';
    foreach($users as $u){ echo '<tr><td>'.h($u['name']).'</td><td>'.h($u['email']).'</td><td>'.$u['role_name'].'</td><td>'.h((string)$u['outlet_name']).'</td><td>'.$u['is_active'].'</td><td><form method="post"><input type="hidden" name="toggle_user_id" value="'.$u['id'].'"><button>Toggle</button></form></td></tr>'; }
    echo '</table>';
    exit;
}

if ($path === '/inventory') {
    $outletId = $user['role_name']==='super_admin' ? (int)($_GET['outlet_id'] ?? 0) : (int)$user['outlet_id'];
    $sql = 'SELECT i.*,o.name outlet_name,p.name product_name,v.size,v.color,v.low_stock_threshold FROM inventory_stocks i JOIN outlets o ON o.id=i.outlet_id JOIN product_variants v ON v.id=i.product_variant_id JOIN products p ON p.id=v.product_id WHERE 1=1';
    $params=[];
    if ($outletId>0){$sql.=' AND i.outlet_id=?';$params[]=$outletId;}
    $sql.=' ORDER BY o.name,p.name';
    $stmt = db()->prepare($sql);$stmt->execute($params);$rows=$stmt->fetchAll();
    echo '<h2>Inventory</h2><a href="/">Back</a>';
    if ($user['role_name']==='super_admin') { $outlets=db()->query('SELECT id,name FROM outlets ORDER BY name')->fetchAll(); echo '<form><select name="outlet_id"><option value="0">All outlets</option>'; foreach($outlets as $o) echo '<option value="'.$o['id'].'"'.($outletId===$o['id']?' selected':'').'>'.h($o['name']).'</option>'; echo '</select><button>Filter</button></form>'; }
    echo '<table border="1" cellpadding="4"><tr><th>Outlet</th><th>Product</th><th>Variant</th><th>Qty</th><th>Low Stock?</th></tr>';
    foreach($rows as $r){$low=((int)$r['quantity']<=(int)$r['low_stock_threshold'])?'YES':'No';echo '<tr><td>'.h($r['outlet_name']).'</td><td>'.h($r['product_name']).'</td><td>'.h($r['size'].'/'.$r['color']).'</td><td>'.$r['quantity'].'</td><td>'.$low.'</td></tr>';}
    echo '</table>'; exit;
}

if ($path === '/sales') {
    $db = db();
    if ($method === 'POST') {
        $assignedOutlet = $user['role_name']==='super_admin' ? (int)$_POST['outlet_id'] : (int)$user['outlet_id'];
        $stockIds = array_map('intval', $_POST['stock_id'] ?? []);
        $quantities = array_map('intval', $_POST['qty'] ?? []);
        $db->beginTransaction();
        try {
            $invoice = 'INV-'.date('YmdHis').'-'.random_int(100,999);
            $db->prepare('INSERT INTO sales(invoice_number,outlet_id,customer_id,user_id,sale_date,subtotal,discount,tax,total,created_at,updated_at) VALUES(?,?,?,?,datetime("now"),0,0,0,0,datetime("now"),datetime("now"))')->execute([$invoice,$assignedOutlet,null,$user['id']]);
            $saleId=(int)$db->lastInsertId(); $subtotal=0;
            foreach($stockIds as $i=>$sid){
                $qty=max(1,$quantities[$i]??1);
                $st=$db->prepare('SELECT i.*,v.selling_price FROM inventory_stocks i JOIN product_variants v ON v.id=i.product_variant_id WHERE i.id=? AND i.outlet_id=?');
                $st->execute([$sid,$assignedOutlet]);
                $stock=$st->fetch();
                if(!$stock) throw new RuntimeException('Invalid stock selected for this outlet');
                if($qty>(int)$stock['quantity']) throw new RuntimeException('Insufficient stock');
                $line=$qty*(float)$stock['selling_price'];$subtotal+=$line;
                $db->prepare('INSERT INTO sale_items(sale_id,product_variant_id,quantity,unit_price,line_total,created_at,updated_at) VALUES(?,?,?,?,?,datetime("now"),datetime("now"))')->execute([$saleId,$stock['product_variant_id'],$qty,$stock['selling_price'],$line]);
                $db->prepare('UPDATE inventory_stocks SET quantity=quantity-?,updated_at=datetime("now") WHERE id=?')->execute([$qty,$sid]);
            }
            $db->prepare('UPDATE sales SET subtotal=?,total=?,updated_at=datetime("now") WHERE id=?')->execute([$subtotal,$subtotal,$saleId]);
            $db->commit();
            redirect('/sales');
        } catch (Throwable $e) { $db->rollBack(); echo 'Sale failed: '.h($e->getMessage()); exit; }
    }
    $outletId = $user['role_name']==='super_admin' ? (int)($_GET['outlet_id'] ?? 0) : (int)$user['outlet_id'];
    $sales = $db->query('SELECT s.*,o.name outlet_name FROM sales s JOIN outlets o ON o.id=s.outlet_id '.($outletId?'WHERE s.outlet_id='.$outletId:'').' ORDER BY s.id DESC LIMIT 50')->fetchAll();
    echo '<h2>Sales</h2><a href="/">Back</a> | <a href="/sales/create">New Sale</a><table border="1" cellpadding="4"><tr><th>Invoice</th><th>Outlet</th><th>Date</th><th>Total</th><th>Print</th></tr>';
    foreach($sales as $s) echo '<tr><td>'.h($s['invoice_number']).'</td><td>'.h($s['outlet_name']).'</td><td>'.h($s['sale_date']).'</td><td>'.$s['total'].'</td><td><a href="/sales/invoice?sale_id='.$s['id'].'">Print</a></td></tr>';
    echo '</table>'; exit;
}

if ($path === '/sales/create') {
    $assignedOutlet = $user['role_name']==='super_admin' ? (int)($_GET['outlet_id'] ?? 0) : (int)$user['outlet_id'];
    echo '<h2>Create Sale</h2><a href="/sales">Back</a><form method="post" action="/sales">';
    if ($user['role_name']==='super_admin') { $outlets=db()->query('SELECT id,name FROM outlets ORDER BY name')->fetchAll(); echo '<select name="outlet_id" onchange="location.href=\'/sales/create?outlet_id=\'+this.value"><option value="">Select outlet</option>'; foreach($outlets as $o) echo '<option value="'.$o['id'].'"'.($assignedOutlet===$o['id']?' selected':'').'>'.h($o['name']).'</option>'; echo '</select>'; }
    else { echo '<input type="hidden" name="outlet_id" value="'.$assignedOutlet.'">'; }
    if ($assignedOutlet){$stocks=db()->prepare('SELECT i.id,p.name,v.size,v.color,i.quantity FROM inventory_stocks i JOIN product_variants v ON v.id=i.product_variant_id JOIN products p ON p.id=v.product_id WHERE i.outlet_id=? AND i.quantity>0 LIMIT 30');$stocks->execute([$assignedOutlet]);$rows=$stocks->fetchAll(); echo '<p>Select 1-3 items:</p>'; for($i=0;$i<3;$i++){ echo '<div><select name="stock_id[]"><option value="">--select--</option>'; foreach($rows as $r){echo '<option value="'.$r['id'].'">'.h($r['name'].' '.$r['size'].'/'.$r['color'].' ('.$r['quantity'].')').'</option>';} echo '</select><input name="qty[]" type="number" min="1" value="1"></div>'; } echo '<button>Create Sale</button>'; }
    echo '</form>'; exit;
}

if ($path === '/sales/invoice') {
    $saleId=(int)($_GET['sale_id']??0);
    $st=db()->prepare('SELECT s.*,o.name outlet_name,u.name cashier FROM sales s JOIN outlets o ON o.id=s.outlet_id JOIN users u ON u.id=s.user_id WHERE s.id=?');$st->execute([$saleId]);$sale=$st->fetch();
    if(!$sale){echo 'Invoice not found';exit;}
    if($user['role_name']!=='super_admin' && (int)$sale['outlet_id']!==(int)$user['outlet_id']){http_response_code(403);echo 'Forbidden';exit;}
    $items=db()->prepare('SELECT si.*,p.name,v.size,v.color FROM sale_items si JOIN product_variants v ON v.id=si.product_variant_id JOIN products p ON p.id=v.product_id WHERE si.sale_id=?');$items->execute([$saleId]);$rows=$items->fetchAll();
    echo '<h2>Invoice '.h($sale['invoice_number']).'</h2><p>Outlet: '.h($sale['outlet_name']).' | Date: '.h($sale['sale_date']).' | Cashier: '.h($sale['cashier']).'</p><table border="1" cellpadding="4"><tr><th>Product</th><th>Variant</th><th>Qty</th><th>Price</th><th>Total</th></tr>'; foreach($rows as $r){echo '<tr><td>'.h($r['name']).'</td><td>'.h($r['size'].'/'.$r['color']).'</td><td>'.$r['quantity'].'</td><td>'.$r['unit_price'].'</td><td>'.$r['line_total'].'</td></tr>';} echo '</table><h3>Grand Total: '.$sale['total'].'</h3><button onclick="window.print()">Print</button>'; exit;
}

if ($path === '/stock-transfers') {
    $db=db();
    if ($method==='POST') {
        $action=$_POST['action']??'create';
        if ($action==='create') {
            $from=(int)$_POST['from_outlet_id'];$to=(int)$_POST['to_outlet_id'];
            if ($user['role_name']!=='super_admin') $from=(int)$user['outlet_id'];
            $db->beginTransaction();
            try {
                $ref='TRF-'.date('YmdHis').'-'.random_int(100,999);
                $db->prepare('INSERT INTO stock_transfers(reference_number,from_outlet_id,to_outlet_id,requested_by,status,requested_at,notes,created_at,updated_at) VALUES(?,?,?,?,"requested",datetime("now"),?,datetime("now"),datetime("now"))')->execute([$ref,$from,$to,$user['id'],trim($_POST['notes']??'')]);
                $tid=(int)$db->lastInsertId();
                foreach(array_map('intval',$_POST['variant_id']??[]) as $i=>$vid){$qty=max(1,(int)($_POST['qty'][$i]??1)); if($vid>0)$db->prepare('INSERT INTO stock_transfer_items(stock_transfer_id,product_variant_id,quantity_requested,quantity_received,created_at,updated_at) VALUES(?,?,?,?,datetime("now"),datetime("now"))')->execute([$tid,$vid,$qty,0]);}
                $db->commit();
            } catch(Throwable $e){$db->rollBack(); echo $e->getMessage(); exit;}
        }
        if ($action==='approve') {
            require_role(['super_admin','outlet_manager']);
            $id=(int)$_POST['id'];
            $t=$db->query('SELECT * FROM stock_transfers WHERE id='.$id)->fetch();
            if(!$t||$t['status']!=='requested'){redirect('/stock-transfers');}
            $items=$db->query('SELECT * FROM stock_transfer_items WHERE stock_transfer_id='.$id)->fetchAll();
            foreach($items as $it){$q=$db->prepare('SELECT quantity FROM inventory_stocks WHERE outlet_id=? AND product_variant_id=?');$q->execute([(int)$t['from_outlet_id'],(int)$it['product_variant_id']]);$have=(int)$q->fetchColumn(); if($have<(int)$it['quantity_requested']){echo 'Cannot approve. Insufficient source stock.';exit;}}
            $db->prepare('UPDATE stock_transfers SET status="approved",approved_by=?,approved_at=datetime("now"),updated_at=datetime("now") WHERE id=?')->execute([$user['id'],$id]);
        }
        if ($action==='receive') {
            $id=(int)$_POST['id'];$t=$db->query('SELECT * FROM stock_transfers WHERE id='.$id)->fetch();
            if(!$t||$t['status']!=='approved'){echo 'Only approved transfer can be received once.';exit;}
            if($user['role_name']!=='super_admin' && (int)$user['outlet_id']!==(int)$t['to_outlet_id']){echo 'Forbidden';exit;}
            $db->beginTransaction();
            try {
                $items=$db->query('SELECT * FROM stock_transfer_items WHERE stock_transfer_id='.$id)->fetchAll();
                foreach($items as $it){
                    $qty=(int)$it['quantity_requested'];
                    $db->prepare('UPDATE inventory_stocks SET quantity=quantity-?,updated_at=datetime("now") WHERE outlet_id=? AND product_variant_id=?')->execute([$qty,$t['from_outlet_id'],$it['product_variant_id']]);
                    $db->prepare('INSERT INTO inventory_stocks(outlet_id,product_variant_id,quantity,created_at,updated_at) VALUES(?,?,?,datetime("now"),datetime("now")) ON CONFLICT(outlet_id,product_variant_id) DO UPDATE SET quantity=quantity+excluded.quantity,updated_at=datetime("now")')->execute([$t['to_outlet_id'],$it['product_variant_id'],$qty]);
                    $db->prepare('UPDATE stock_transfer_items SET quantity_received=?,updated_at=datetime("now") WHERE id=?')->execute([$qty,$it['id']]);
                }
                $db->prepare('UPDATE stock_transfers SET status="received",received_by=?,received_at=datetime("now"),updated_at=datetime("now") WHERE id=?')->execute([$user['id'],$id]);
                $db->commit();
            } catch(Throwable $e){$db->rollBack();echo $e->getMessage();exit;}
        }
        if ($action==='cancel') { $db->prepare('UPDATE stock_transfers SET status="cancelled",updated_at=datetime("now") WHERE id=? AND status="requested"')->execute([(int)$_POST['id']]); }
        redirect('/stock-transfers');
    }
    $scope = $user['role_name']==='super_admin' ? '' : ' WHERE from_outlet_id='.(int)$user['outlet_id'].' OR to_outlet_id='.(int)$user['outlet_id'];
    $trs=$db->query('SELECT t.*,f.name from_name,to1.name to_name FROM stock_transfers t JOIN outlets f ON f.id=t.from_outlet_id JOIN outlets to1 ON to1.id=t.to_outlet_id'.$scope.' ORDER BY t.id DESC')->fetchAll();
    $outlets=$db->query('SELECT id,name FROM outlets ORDER BY name')->fetchAll();
    $variants=$db->query('SELECT v.id,p.name,v.size,v.color FROM product_variants v JOIN products p ON p.id=v.product_id LIMIT 100')->fetchAll();
    echo '<h2>Stock Transfers</h2><a href="/">Back</a><h3>New Request</h3><form method="post"><input type="hidden" name="action" value="create">';
    if($user['role_name']==='super_admin'){echo 'From <select name="from_outlet_id">';foreach($outlets as $o)echo '<option value="'.$o['id'].'">'.h($o['name']).'</option>';echo '</select>';} else {echo 'From outlet: '.(int)$user['outlet_id'].'<input type="hidden" name="from_outlet_id" value="'.$user['outlet_id'].'">';}
    echo ' To <select name="to_outlet_id">';foreach($outlets as $o)echo '<option value="'.$o['id'].'">'.h($o['name']).'</option>';echo '</select><br>';
    for($i=0;$i<3;$i++){echo '<select name="variant_id[]"><option value="">--variant--</option>';foreach($variants as $v)echo '<option value="'.$v['id'].'">'.h($v['name'].' '.$v['size'].'/'.$v['color']).'</option>';echo '</select><input name="qty[]" type="number" min="1" value="1"><br>';}
    echo '<input name="notes" placeholder="Notes"><button>Create Request</button></form>';
    echo '<table border="1" cellpadding="4"><tr><th>Ref</th><th>From</th><th>To</th><th>Status</th><th>Action</th></tr>';
    foreach($trs as $t){echo '<tr><td>'.$t['reference_number'].'</td><td>'.h($t['from_name']).'</td><td>'.h($t['to_name']).'</td><td>'.$t['status'].'</td><td>';
        if($t['status']==='requested'){echo '<form method="post" style="display:inline"><input type="hidden" name="id" value="'.$t['id'].'"><input type="hidden" name="action" value="approve"><button>Approve</button></form><form method="post" style="display:inline"><input type="hidden" name="id" value="'.$t['id'].'"><input type="hidden" name="action" value="cancel"><button>Cancel</button></form>';}
        if($t['status']==='approved'){echo '<form method="post" style="display:inline"><input type="hidden" name="id" value="'.$t['id'].'"><input type="hidden" name="action" value="receive"><button>Receive</button></form>';}
        echo '</td></tr>';}
    echo '</table>';exit;
}

if ($path === '/reports') {
    $db=db();
    $from=$_GET['from'] ?? date('Y-m-01');
    $to=$_GET['to'] ?? date('Y-m-d');
    $outletFilter=$user['role_name']==='super_admin' ? (int)($_GET['outlet_id']??0) : (int)$user['outlet_id'];
    $where=' WHERE date(s.sale_date) BETWEEN ? AND ? '.($outletFilter?' AND s.outlet_id='.$outletFilter:'');
    $daily=$db->prepare('SELECT date(s.sale_date) day, SUM(s.total) total FROM sales s'.$where.' GROUP BY day ORDER BY day DESC LIMIT 31');$daily->execute([$from,$to]);$dailyRows=$daily->fetchAll();
    $monthly=$db->prepare('SELECT strftime("%Y-%m", s.sale_date) month, SUM(s.total) total FROM sales s'.$where.' GROUP BY month ORDER BY month DESC LIMIT 12');$monthly->execute([$from,$to]);$monthRows=$monthly->fetchAll();
    $pws=$db->prepare('SELECT p.name,SUM(si.quantity) qty,SUM(si.line_total) total FROM sale_items si JOIN sales s ON s.id=si.sale_id JOIN product_variants v ON v.id=si.product_variant_id JOIN products p ON p.id=v.product_id'.$where.' GROUP BY p.id ORDER BY qty DESC LIMIT 20');$pws->execute([$from,$to]);$productRows=$pws->fetchAll();
    $stockSql='SELECT o.name outlet,SUM(i.quantity) units FROM inventory_stocks i JOIN outlets o ON o.id=i.outlet_id'.($outletFilter?' WHERE i.outlet_id='.$outletFilter:'').' GROUP BY o.id';$stockRows=$db->query($stockSql)->fetchAll();
    $low=$db->query('SELECT o.name outlet,p.name,v.size,v.color,i.quantity FROM inventory_stocks i JOIN outlets o ON o.id=i.outlet_id JOIN product_variants v ON v.id=i.product_variant_id JOIN products p ON p.id=v.product_id WHERE i.quantity<=v.low_stock_threshold'.($outletFilter?' AND i.outlet_id='.$outletFilter:'').' LIMIT 50')->fetchAll();
    $outlets=$db->query('SELECT id,name FROM outlets ORDER BY name')->fetchAll();
    echo '<h2>Reports</h2><a href="/">Back</a><form><input type="date" name="from" value="'.$from.'"><input type="date" name="to" value="'.$to.'">'; if($user['role_name']==='super_admin'){echo '<select name="outlet_id"><option value="0">All outlets</option>';foreach($outlets as $o)echo '<option value="'.$o['id'].'"'.($outletFilter===$o['id']?' selected':'').'>'.h($o['name']).'</option>';echo '</select>';} echo '<button>Apply</button></form>';
    echo '<h3>Daily Sales</h3><table border="1">';foreach($dailyRows as $r)echo '<tr><td>'.$r['day'].'</td><td>'.$r['total'].'</td></tr>';echo '</table>';
    echo '<h3>Monthly Sales</h3><table border="1">';foreach($monthRows as $r)echo '<tr><td>'.$r['month'].'</td><td>'.$r['total'].'</td></tr>';echo '</table>';
    echo '<h3>Outlet Stock</h3><table border="1">';foreach($stockRows as $r)echo '<tr><td>'.h($r['outlet']).'</td><td>'.$r['units'].'</td></tr>';echo '</table>';
    echo '<h3>Low Stock</h3><table border="1">';foreach($low as $r)echo '<tr><td>'.h($r['outlet']).'</td><td>'.h($r['name'].' '.$r['size'].'/'.$r['color']).'</td><td>'.$r['quantity'].'</td></tr>';echo '</table>';
    echo '<h3>Product-wise Sales</h3><table border="1">';foreach($productRows as $r)echo '<tr><td>'.h($r['name']).'</td><td>'.$r['qty'].'</td><td>'.$r['total'].'</td></tr>';echo '</table>';
    exit;
}

http_response_code(404);
echo 'Not Found';
