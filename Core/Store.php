<?php 

// The merchant's own counter: somebody walks into the shop, the seller rings up
// what they are holding, and the customer pays by presenting the QR code on
// their wallet page. It is the storefront checkout turned around, so it writes
// exactly the same order rather than inventing a second kind of sale.
//
// The basket lives in the seller's session, apart from the shopping cart.
// Money only leaves a wallet once its owner reads the seller the code texted to
// them for that exact sale: a wallet code alone says who is paying, not that
// they agree to.

function Store_key()
{
        return 'store_basket';
    }

function Store_settings()
{
        $config = load_config('store');
        $maximum = (float) ($config['max_sale'] ?? 200000);

        return [
            'max_sale' => $maximum > 0 ? $maximum : 0.0,
        ];
    }

function Store_raw()
{
        $basket = get_session(Store_key());

        return is_array($basket) ? $basket : [];
    }

function Store_save(array $basket)
{
        set_session(Store_key(), $basket);

        // Whatever was waiting for approval was for the old basket.
        Store_cancelApproval();
    }

// A seller may only ring up their own published stock, so a counter cannot// be used to sell somebody else's product or something moderation has pulled.
function Store_sellable(int $merchantId, int $productId)
{
        $row = Product_findById($productId);

        if ($row === null || (int) $row['merchant_id'] !== $merchantId){
            throw new Exception("That product is not one of yours");
        }

        if ($row['status'] != 'published'){
            throw new Exception($row['name'] . " is hidden, so it cannot be sold");
        }

        return $row;
    }

function Store_add(int $merchantId, int $productId, int $quantity = 1)
{
        $row = Store_sellable($merchantId, $productId);

        if ((int) $row['stock'] < 1){
            throw new Exception($row['name'] . " is out of stock");
        }

        $quantity = $quantity < 1 ? 1 : $quantity;
        $basket = Store_raw();
        $wanted = (isset($basket[$productId]) ? (int) $basket[$productId] : 0) + $quantity;

        if ($wanted > (int) $row['stock']){
            $wanted = (int) $row['stock'];
        }

        $basket[$productId] = $wanted;
        Store_save($basket);

        return $wanted;
    }

function Store_remove(int $productId)
{
        $basket = Store_raw();
        unset($basket[$productId]);
        Store_save($basket);
    }

function Store_clear()
{
        Store_save([]);
    }

function Store_items(int $merchantId)
{
        $basket = Store_raw();

        if (empty($basket)){
            return [];
        }

        $items = [];

        foreach (Product_findMany(array_keys($basket)) as $row){
            $id = (int) $row['id'];

            // Anything that stopped being this merchant's to sell drops out of
            // the basket rather than sitting there waiting to fail at payment.
            if ((int) $row['merchant_id'] !== $merchantId || $row['status'] != 'published'){
                continue;
            }

            $quantity = (int) $basket[$id];
            if ($quantity < 1){
                continue;
            }

            $price = (float) $row['price'];
            $items[] = [
                'product_id' => $id,
                'name' => $row['name'],
                'price' => $price,
                'quantity' => $quantity,
                'stock' => (int) $row['stock'],
                'subtotal' => $price * $quantity,
            ];
        }

        return $items;
    }

function Store_total(int $merchantId)
{
        $total = 0.0;

        foreach (Store_items($merchantId) as $item){
            $total = $total + $item['subtotal'];
        }

        return $total;
    }

// A scanner hands over whatever the QR code carried, which is the payload// the wallet chose rather than the bare code. Both are accepted, so the// seller can scan it or read it off the customer's screen and type it.
function Store_readWalletCode(string $scanned)
{
        return new WalletCode($scanned);
    }

function Store_customerFor(WalletCode $code)
{
        $account = Wallet_findByCode($code);

        if ($account === null){
            throw new Exception("That wallet code does not belong to any account");
        }

        return $account;
    }

// Everything that can stop a sale, checked both when approval is asked for and
// again when the code comes back. Returns the total.
function Store_guardSale(array $items, array $account)
{
        if (empty($items)){
            throw new Exception("Ring something up before taking a payment");
        }

        if (User_isSeller($account)){
            throw new Exception("That is a seller account. The buyer needs a customer wallet.");
        }

        if (!User_isVerified($account)){
            throw new Exception("That customer has not verified their phone number yet, so their wallet is not spendable");
        }

        $total = 0.0;
        foreach ($items as $item){
            $total = $total + $item['subtotal'];
        }

        $settings = Store_settings();
        if ($settings['max_sale'] > 0 && $total > $settings['max_sale']){
            throw new Exception("A counter sale cannot be more than " . format_money($settings['max_sale']));
        }

        // The balance itself is the customer's business, not the seller's.
        if (Wallet_balance((int) $account['id']) < $total){
            throw new Exception("That wallet does not hold enough for " . format_money($total));
        }

        foreach ($items as $item){
            $row = Product_findById((int) $item['product_id']);

            if ($row === null || (int) $row['stock'] < (int) $item['quantity']){
                throw new Exception($item['name'] . " does not have enough stock left");
            }
        }

        return $total;
    }

// What was approved: these goods, this many, at these prices.
function Store_fingerprint(array $items)
{
        $lines = [];
        foreach ($items as $item){
            $lines[] = $item['product_id'] . ':' . $item['quantity'] . ':' . number_format($item['price'], 2, '.', '');
        }
        sort($lines);

        return hash('sha256', implode('|', $lines));
    }

function Store_requestApproval(array $merchant, WalletCode $code)
{
        $items = Store_items((int) $merchant['id']);

        if (empty($items)){
            throw new Exception("Ring something up before taking a payment");
        }

        $account = Store_customerFor($code);
        $total = Store_guardSale($items, $account);
        $userId = (int) $account['id'];

        Verification_issue(
            $userId,
            'counter_sale',
            'Pay NGN ' . number_format($total, 2) . ' to ' . $merchant['business_name'] . '.'
        );

        $open = Verification_open($userId, 'counter_sale');

        // The code's own row is remembered, so a code the customer was sent for
        // somebody else's sale cannot complete this one.
        set_session('store_pending', [
            'merchant_id' => (int) $merchant['id'],
            'customer_id' => $userId,
            'code_id' => (int) $open['id'],
            'fingerprint' => Store_fingerprint($items),
        ]);

        return ['customer' => $account, 'total' => $total];
    }

// The sale waiting for a code, or null if there is none that could still work.
function Store_pending(int $merchantId)
{
        $pending = get_session('store_pending');

        if (!is_array($pending) || $pending['merchant_id'] !== $merchantId){
            return null;
        }

        $open = Verification_open($pending['customer_id'], 'counter_sale');

        if ($open === null || (int) $open['id'] !== $pending['code_id'] || strtotime($open['expires_at']) < time()){
            return null;
        }

        return $pending;
    }

function Store_cancelApproval()
{
        forget_session('store_pending');
    }

// Everything that can be refused is refused before a single row is written,
// and what is written is written inside one transaction, so a counter that
// fails leaves the balance, the stock and the order book exactly as they were.
function Store_charge(array $merchant, VerificationCode $code)
{
        $merchantId = (int) $merchant['id'];
        $pending = Store_pending($merchantId);

        if ($pending === null){
            Store_cancelApproval();
            throw new Exception("There is no sale waiting for a code. Scan the customer's wallet again.");
        }

        $items = Store_items($merchantId);

        if (Store_fingerprint($items) !== $pending['fingerprint']){
            Store_cancelApproval();
            throw new Exception("The basket changed after the code was sent. Ask for a new one.");
        }

        $account = User_findById($pending['customer_id']);
        $total = Store_guardSale($items, $account);

        // Wrong guesses are counted and committed here, outside the sale.
        Verification_check((int) $account['id'], 'counter_sale', $code);
        Store_cancelApproval();

        $reference = new PaymentReference(generate_reference('STORE'));
        $customer = [
            'user_id' => (int) $account['id'],
            'name' => $account['name'],
            'email' => (string) $account['email'],
            'phone' => (string) $account['phone'],
            // Nothing is being delivered. Where the goods changed hands is the
            // counter, so that is what the order records.
            'address' => 'Collected at ' . $merchant['business_name'] . ', ' . $merchant['business_address'],
        ];

        $opened = db_begin_transaction();
        try {
            $id = Order_place($customer, $items, $total, 'wallet', $reference, [
                'channel' => 'store',
                'merchant_id' => $merchantId,
            ]);

            Wallet_debit((int) $account['id'], new PositiveMoney($total), $reference);
            Order_markPaid($reference);

            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            }
            throw $e;
        }

        Store_clear();

        do_action(new StoreSaleCompletedHook(
            $id,
            $merchantId,
            (int) $account['id'],
            $reference->value(),
            $total,
            (string) $account['email']
        ));

        return [
            'order_id' => $id,
            'reference' => $reference->value(),
            'total' => $total,
            'customer' => $account,
        ];
    }

// A receipt is only ever shown for a sale this merchant made themselves.
function Store_sale(int $merchantId, PaymentReference $reference)
{
        $row = Order_findByReference($reference);

        if ($row === null || (int) $row['merchant_id'] !== $merchantId || $row['channel'] != 'store'){
            throw new Exception("404");
        }

        return [
            'order' => $row,
            'items' => Order_items((int) $row['id']),
        ];
    }

