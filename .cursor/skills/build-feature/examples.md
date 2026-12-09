# Worked example: order history

A feature that touches every layer. Core owns orders and announces them; one module turns them into a page; a second module extends pricing without Core knowing it exists.

The `orders` columns below are illustrative. In real work, use only columns that exist in the schema.

## Files added

```
Events/Hooks/OrderPlacedHook.php
Events/Filters/OrderTotalFilter.php
Core/Order.php          (functions Order_place, Order_recent, …)
Modules/OrderModule.php (functions OrderModule_*, pages call them)
Modules/DiscountModule.php
pages/orders.page.php
pages/orders/place.page.php
```

Nothing else changes. No loader, bootstrap, or route table is edited. Listeners register by naming convention alone.

## 1. The event contract

`Events/Hooks/OrderPlacedHook.php` — a notification carrying what listeners need:

```php
<?php 

class OrderPlacedHook{

    public int $id = 0;
    public string $email = '';
    public float $total = 0.0;

    function __construct(int $id, string $email, float $total){
        $this->id = $id;
        $this->email = $email;
        $this->total = $total;
    }
}
```

`Events/Filters/OrderTotalFilter.php` — a contribution point with a mutator:

```php
<?php 

class OrderTotalFilter{

    public float $total = 0.0;

    public function __construct(float $total){
        $this->total = $total;
    }

    public function discount(float $amount){
        $this->total = $this->total - $amount;
        if ($this->total < 0) {
            $this->total = 0;
        }
    }
}
```

## 2. Core capability (functions)

`Core/Order.php` — owns persistence and rules, applies the filter before saving, fires the hook after:

```php
<?php 

function Order_place(string $email, float $total){
    $orderTotal = apply_filter(new OrderTotalFilter($total));

    db_begin_transaction();
    try {
        db_query(
            "INSERT INTO orders (email, total, status) VALUES (?, ?, ?)",
            [$email, $orderTotal->total, 'pending']
        );
        $id = (int) db_insert_id();
        db_commit();
    } catch (Exception $e) {
        db_rollback();
        throw $e;
    }

    do_action(new OrderPlacedHook($id, $email, $orderTotal->total));

    return $id;
}

function Order_recent(int $limit = 20){
    $limit = (int) $limit;

    return db_fetch_all("SELECT * FROM orders ORDER BY id DESC LIMIT {$limit}");
}

function Order_totalPaid(){
    return db_sum("SELECT * FROM orders WHERE status = ?", 'total', ['paid']);
}
```

`db_insert_id()` returns a string, so cast it before handing it to a typed `int` property. The `LIMIT` value is cast to `int` by the signature rather than bound, because MySQL cannot bind `LIMIT` under real prepared statements — every value that comes from a request still goes through the params array.

## 3. Module as page controller (functions)

`Modules/OrderModule.php` — view/action logic only, no SQL. No class and no `add_filter`:

```php
<?php

function OrderModule_index()
{
    return [
        'orders' => Order_recent(),
        'paid' => Order_totalPaid(),
        'flash' => take_flash(),
    ];
}

function OrderModule_place()
{
    $email = get_request_param('email');
    $total = get_request_param('total');
    if (!$email || !is_numeric($total)) {
        throw new Exception("404");
    }

    $id = Order_place($email, (float) $total);
    set_flash('Order ' . $id . ' placed', 'success');
    redirect('/orders');
}
```

`pages/orders.page.php`:

```php
<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = OrderModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<h1>Orders</h1>
<p>Paid to date: <?php echo number_format($paid, 2); ?></p>
<ul>
<?php foreach ($orders as $order): ?>
    <li>
        #<?php echo (int) $order['id']; ?>
        <?php echo htmlspecialchars($order['email']); ?>
        <?php echo number_format($order['total'], 2); ?>
        (<?php echo htmlspecialchars($order['status']); ?>)
    </li>
<?php endforeach; ?>
</ul>
<?php
fe_stop();
```

`pages/orders/place.page.php` (POST only):

```php
<?php

if (get_request_method() !== 'POST') {
    throw new Exception("404");
}

OrderModule_place();
```

Controller functions take no arguments, so request input is read with `get_request_param()`.

## 4. Second module extends the first

`Modules/DiscountModule.php` — changes pricing and reacts to placement without touching `Core/Order.php`. Listeners are named `{Basename}_{EventClass}` so `apply_filter` / `do_action` find them automatically:

```php
<?php

function DiscountModule_OrderTotalFilter(OrderTotalFilter $orderTotalFilter)
{
    $orderTotalFilter->discount(5.00);
}

function DiscountModule_OrderPlacedHook(OrderPlacedHook $orderPlacedHook)
{
    error_log("Order {$orderPlacedHook->id} placed for {$orderPlacedHook->email}");
}
```

Delete this file and orders still place at full price. That is the test of whether the boundary is right.

## Flow at runtime

```
POST /orders/place
  → route_listen includes pages/orders/place.page.php
  → OrderModule_place reads the request, calls Order_place
  → Order_place applies OrderTotalFilter  → DiscountModule_OrderTotalFilter takes 5.00 off
  → Order_place writes in a transaction
  → Order_place fires OrderPlacedHook     → DiscountModule_OrderPlacedHook logs it
```

Core called nothing module-specific. It applied a filter and fired a hook; the modules chose to participate by exporting correctly named functions.

## Common mistakes this example avoids

| Mistake | What it looks like | Correct move |
|---------|--------------------|--------------|
| Core knowing modules | `Core/Order.php` calling `DiscountModule_…` | Apply a filter / fire a hook; let naming discovery find listeners |
| SQL in the page controller | `db_fetch_all()` inside `OrderModule_index` | Query in `Core/Order.php`, module calls `Order_recent()` |
| Manual registration | `add_filter(...)` at file bottom | Name the function `DiscountModule_OrderTotalFilter` |
| Hook used for data | Reading a return value from `do_action()` | Use a filter; `do_action()` returns nothing |
| Class in Modules/Core | `class OrderModule { … }` | Free functions `OrderModule_index()`, etc. |
| Wrong listener name | `DiscountModule_applyDiscount` | Must be `{Basename}_{FilterOrHookClass}` |
| Helper name collision | `function order_place()` beside `Order_place()` | PHP treats them as the same function |
