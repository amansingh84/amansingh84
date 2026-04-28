<?php

declare(strict_types=1);

$db = db();
$db->beginTransaction();

$now = date('Y-m-d H:i:s');

$roles = [
    ['super_admin', 'Super Admin'],
    ['outlet_manager', 'Outlet Manager'],
    ['staff', 'Staff'],
];
$stmt = $db->prepare('INSERT INTO roles(name,label,created_at,updated_at) VALUES(?,?,?,?)');
foreach ($roles as $r) { $stmt->execute([$r[0], $r[1], $now, $now]); }

$outlets = [
    ['Jabalpur Main Outlet','JBP-MAIN','Jabalpur'],['Indore Outlet','IND-01','Indore'],['Bhopal Outlet','BPL-01','Bhopal'],
    ['Gwalior Outlet','GWL-01','Gwalior'],['Ujjain Outlet','UJN-01','Ujjain'],['Sagar Outlet','SGR-01','Sagar'],
    ['Satna Outlet','STN-01','Satna'],['Rewa Outlet','RWA-01','Rewa'],['Katni Outlet','KTN-01','Katni'],
];
$stmt = $db->prepare('INSERT INTO outlets(name,code,city,state,address,is_main,is_active,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?)');
foreach ($outlets as $i => $o) { $stmt->execute([$o[0],$o[1],$o[2],'Madhya Pradesh',$o[2].', Madhya Pradesh',$i===0?1:0,1,$now,$now]); }

$roleId = fn(string $name): int => (int)$db->query("SELECT id FROM roles WHERE name='$name'")->fetchColumn();

$users = [];
$users[] = ['Business Owner','owner@example.com','password',$roleId('super_admin'),1,1];
for ($i=2;$i<=9;$i++) { $users[] = ['Manager '.$i,'manager'.$i.'@example.com','password',$roleId('outlet_manager'),$i,1]; }
for ($i=2;$i<=9;$i++) {
    $users[] = ['Staff A'.$i,'staffA'.$i.'@example.com','password',$roleId('staff'),$i,1];
    $users[] = ['Staff B'.$i,'staffB'.$i.'@example.com','password',$roleId('staff'),$i,1];
}
$stmt = $db->prepare('INSERT INTO users(name,email,password,role_id,outlet_id,is_active,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?)');
foreach ($users as $u) { $stmt->execute([$u[0],$u[1],password_hash($u[2], PASSWORD_BCRYPT),$u[3],$u[4],$u[5],$now,$now]); }

$categories=['Shirts','T-Shirts','Jeans','Trousers','Kurtas']; $brands=['Urban Wear','Classic Line','Madhya Style','Thread House'];
$stmt=$db->prepare('INSERT INTO categories(name,slug,is_active,created_at,updated_at) VALUES(?,?,?,?,?)');
foreach($categories as $c){$stmt->execute([$c,strtolower(str_replace(' ','-',$c)),1,$now,$now]);}
$stmt=$db->prepare('INSERT INTO brands(name,slug,is_active,created_at,updated_at) VALUES(?,?,?,?,?)');
foreach($brands as $b){$stmt->execute([$b,strtolower(str_replace(' ','-',$b)),1,$now,$now]);}

$catIds=$db->query('SELECT id FROM categories')->fetchAll(PDO::FETCH_COLUMN);
$brandIds=$db->query('SELECT id FROM brands')->fetchAll(PDO::FETCH_COLUMN);
$pstmt=$db->prepare('INSERT INTO products(category_id,brand_id,name,slug,sku,is_active,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?)');
$vstmt=$db->prepare('INSERT INTO product_variants(product_id,size,color,variant_code,purchase_price,selling_price,low_stock_threshold,is_active,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?)');
$sizes=['S','M','L','XL','XXL']; $colors=['Black','Blue','White','Maroon','Green'];
for($i=1;$i<=20;$i++){
    $name='Product '.$i; $sku='SKU-'.str_pad((string)$i,4,'0',STR_PAD_LEFT);
    $pstmt->execute([$catIds[array_rand($catIds)],$brandIds[array_rand($brandIds)],$name,'product-'.$i,$sku,1,$now,$now]);
    $pid=(int)$db->lastInsertId();
    for($v=0;$v<5;$v++){
        $size=$sizes[$v];$color=$colors[array_rand($colors)];
        $purchase=random_int(200,700);$sell=$purchase+random_int(150,450);
        $vstmt->execute([$pid,$size,$color,$sku.'-'.$size.'-'.strtoupper(substr($color,0,3)),$purchase,$sell,random_int(3,8),1,$now,$now]);
    }
}

$variants=$db->query('SELECT id,low_stock_threshold FROM product_variants')->fetchAll();
$istmt=$db->prepare('INSERT INTO inventory_stocks(outlet_id,product_variant_id,quantity,created_at,updated_at) VALUES(?,?,?,?,?)');
foreach(range(1,9) as $outlet){
    foreach($variants as $v){
        $qty=random_int(2,40);
        if (random_int(1,10)<=2) { $qty=random_int(0,(int)$v['low_stock_threshold']); }
        $istmt->execute([$outlet,(int)$v['id'],$qty,$now,$now]);
    }
}

$saleStmt=$db->prepare('INSERT INTO sales(invoice_number,outlet_id,user_id,sale_date,subtotal,discount,tax,total,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?)');
$itemStmt=$db->prepare('INSERT INTO sale_items(sale_id,product_variant_id,quantity,unit_price,line_total,created_at,updated_at) VALUES(?,?,?,?,?,?,?)');
for($n=1;$n<=50;$n++){
    $outlet=random_int(1,9);
    $cashier=(int)$db->query("SELECT id FROM users WHERE outlet_id=$outlet ORDER BY RANDOM() LIMIT 1")->fetchColumn();
    $saleDate=date('Y-m-d H:i:s', strtotime('-'.random_int(0,40).' days'));
    $invoice='INV-DEMO-'.str_pad((string)$n,4,'0',STR_PAD_LEFT);
    $saleStmt->execute([$invoice,$outlet,$cashier,$saleDate,0,0,0,0,$now,$now]);
    $saleId=(int)$db->lastInsertId();
    $stocks=$db->query("SELECT i.product_variant_id, i.quantity, v.selling_price FROM inventory_stocks i JOIN product_variants v ON v.id=i.product_variant_id WHERE i.outlet_id=$outlet AND i.quantity>0 ORDER BY RANDOM() LIMIT 3")->fetchAll();
    $total=0;
    foreach($stocks as $s){$qty=min((int)$s['quantity'], random_int(1,2)); if($qty<1) continue; $line=$qty*(float)$s['selling_price']; $total+=$line; $itemStmt->execute([$saleId,$s['product_variant_id'],$qty,$s['selling_price'],$line,$now,$now]); $db->prepare('UPDATE inventory_stocks SET quantity=quantity-? WHERE outlet_id=? AND product_variant_id=?')->execute([$qty,$outlet,$s['product_variant_id']]);}
    $db->prepare('UPDATE sales SET subtotal=?, total=? WHERE id=?')->execute([$total,$total,$saleId]);
}

$db->commit();
